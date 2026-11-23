<?php

namespace App\Models;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    // السجل ما يتعدّلش، فما يحتاجش updated_at
    public const UPDATED_AT = null;

    // نوع العملية: [الفعل، لون الشارة]
    public const EVENTS = [
        'created' => ['أضاف', 'success'],
        'updated' => ['عدّل', 'primary'],
        'deleted' => ['حذف', 'danger'],
        'pickup' => ['تسليم سيارة', 'warning'],
        'return' => ['استلام سيارة', 'info'],
        'cancelled' => ['إلغاء حجز', 'danger'],
        'deposit' => ['تسوية تأمين', 'info'],
        'settings' => ['الإعدادات', 'dark'],
        'login' => ['دخول', 'secondary'],
        'logout' => ['خروج', 'secondary'],
        'login_failed' => ['دخول فاشل', 'warning'],
        'export' => ['تصدير', 'dark'],
    ];

    protected $fillable = [
        'user_id',
        'event',
        'subject_type',
        'subject_id',
        'booking_id',
        'description',
        'changes',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    // لما يكون أكبر من صفر، ما نسجلوش (عمليات داخلية مسجّلة بطريقة ثانية)
    private static int $muted = 0;

    /**
     * نسجّلوا عملية في السجل
     *
     * @param  array<string, array{old: ?string, new: ?string}>  $changes
     */
    public static function record(
        string $event,
        string $description,
        ?Model $subject = null,
        array $changes = [],
        ?int $userId = null,
    ): ?self {
        if (! self::enabled()) {
            return null;
        }

        return static::create([
            'user_id' => $userId ?? auth()->id(),
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'booking_id' => self::bookingIdOf($subject),
            'description' => Str::limit($description, 495),
            'changes' => $changes ?: null,
            'ip_address' => request()->ip(),
        ]);
    }

    // التسجيل شغّال توا؟
    // ما نسجلوش أوامر الطرفية (البيانات التجريبية مثلًا)، إلا في الاختبارات
    public static function enabled(): bool
    {
        return self::$muted === 0 && (! app()->runningInConsole() || app()->runningUnitTests());
    }

    // نشغّلوا كود من غير تسجيل تلقائي (نستعملوها لما نسجلوا العملية بوصف أوضح بأنفسنا)
    public static function muted(callable $callback): mixed
    {
        self::$muted++;
        try {
            return $callback();
        } finally {
            self::$muted--;
        }
    }

    // تنسيق أي قيمة للعرض: التاريخ، الحالة، نعم/لا...
    public static function format(mixed $value): ?string
    {
        return match (true) {
            $value === null, $value === '' => null,
            $value instanceof BackedEnum => method_exists($value, 'label') ? $value->label() : (string) $value->value,
            $value instanceof DateTimeInterface => $value->format($value->format('H:i:s') === '00:00:00' ? 'Y-m-d' : 'Y-m-d H:i'),
            is_bool($value) => $value ? 'نعم' : 'لا',
            default => Str::limit((string) $value, 120),
        };
    }

    private static function bookingIdOf(?Model $subject): ?int
    {
        if ($subject instanceof Booking) {
            return $subject->id;
        }

        $bookingId = $subject?->getAttribute('booking_id');

        return $bookingId ? (int) $bookingId : null;
    }

    // فلاتر صفحة السجل والتصدير
    /** @param  array<string, mixed>  $filters */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['event'] ?? null, fn ($q, $event) => $q->where('event', $event))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where('description', 'like', "%{$search}%"));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event][0] ?? $this->event;
    }

    public function eventColor(): string
    {
        return self::EVENTS[$this->event][1] ?? 'secondary';
    }
}
