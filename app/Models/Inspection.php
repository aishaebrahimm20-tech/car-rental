<?php

namespace App\Models;

use App\Enums\InspectionType;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Inspection extends Model
{
    use RecordsActivity;

    // مستويات الوقود
    public const FUEL_LEVELS = [
        0 => 'فارغ',
        1 => '¼',
        2 => '½',
        3 => '¾',
        4 => 'ممتلئ',
    ];

    // بنود الفحص (سليم / فيه مشكلة)
    public const CHECKLIST = [
        'tires' => 'الإطارات',
        'spare_tire' => 'الإطار الاحتياطي',
        'tools' => 'الرافعة وأدوات الطوارئ',
        'lights' => 'الأضواء والإشارات',
        'ac' => 'المكيّف',
        'glass' => 'الزجاج والمرايا',
        'interior' => 'نظافة الداخل',
        'documents' => 'أوراق السيارة (الكتيّب)',
    ];

    protected $fillable = [
        'booking_id',
        'type',
        'user_id',
        'fuel_level',
        'checklist',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => InspectionType::class,
            'fuel_level' => 'integer',
            'checklist' => 'array',
        ];
    }

    // لما ينمسح الفحص، تنمسح صوره من الجهاز كمان
    protected static function booted(): void
    {
        static::deleting(function (Inspection $inspection) {
            Storage::disk('local')->deleteDirectory($inspection->folder());
        });
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<InspectionPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(InspectionPhoto::class)->orderBy('id');
    }

    // ===== سجل العمليات =====
    public function activityEvents(): array
    {
        return ['created', 'deleted'];
    }

    public function activityLabel(): string
    {
        return $this->type->label().' للحجز #'.$this->booking_id;
    }

    // مجلد صور هذا الفحص (داخل storage/app/private)
    public function folder(): string
    {
        return 'inspections/'.$this->booking_id.'/'.$this->type->value;
    }

    public function fuelLabel(): string
    {
        return self::FUEL_LEVELS[$this->fuel_level] ?? '—';
    }

    // البند سليم؟
    public function isOk(string $item): bool
    {
        return (bool) ($this->checklist[$item] ?? false);
    }

    // أسماء البنود اللي فيها مشكلة
    /** @return list<string> */
    public function problems(): array
    {
        $labels = [];
        foreach (self::CHECKLIST as $key => $label) {
            if (! $this->isOk($key)) {
                $labels[] = $label;
            }
        }

        return $labels;
    }

    // صورة جهة معينة (أمام، خلف...)
    public function photoAt(string $position): ?InspectionPhoto
    {
        return $this->photos->firstWhere('position', $position);
    }

    /** @return Collection<int, InspectionPhoto> */
    public function extraPhotos(): Collection
    {
        return $this->photos->where('position', 'extra')->values();
    }
}
