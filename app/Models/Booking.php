<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\InspectionType;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use RecordsActivity;

    protected $fillable = [
        'customer_id',
        'car_id',
        'user_id',
        'start_date',
        'end_date',
        'days',
        'daily_rate',
        'total_amount',
        'status',
        'notes',
        'pickup_mileage',
        'return_mileage',
        'picked_up_at',
        'returned_at',
        'cancelled_at',
        'deposit_amount',
        'deposit_deducted',
        'deposit_notes',
        'deposit_settled_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'days' => 'integer',
            'daily_rate' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'status' => BookingStatus::class,
            'pickup_mileage' => 'integer',
            'return_mileage' => 'integer',
            'picked_up_at' => 'datetime',
            'returned_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'deposit_amount' => 'decimal:2',
            'deposit_deducted' => 'decimal:2',
            'deposit_settled_at' => 'datetime',
        ];
    }
    // ===== العلاقات =====

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** @return BelongsTo<Car, $this> */
    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // الحجز "عنده عدة" دفعات
    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('paid_at')->latest('id');
    }

    // ===== سجل العمليات =====
    // الإنشاء يتسجّل تلقائيًا، والباقي (تسليم، استلام، إلغاء...) يتسجّل من الكنترولر بوصف واضح
    public function activityEvents(): array
    {
        return ['created'];
    }

    public function activityLabel(): string
    {
        return "الحجز #{$this->id} ({$this->customer->full_name} — {$this->car->brand} {$this->car->model})";
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('id');
    }

    // فحوصات السيارة (تسليم وإرجاع)
    /** @return HasMany<Inspection, $this> */
    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    // فحص معيّن (التسليم أو الإرجاع) لو موجود
    public function inspection(InspectionType $type): ?Inspection
    {
        return $this->inspections->first(fn (Inspection $inspection) => $inspection->type === $type);
    }

    // نقدروا نسجّلوا الفحص هذا توا؟
    // التسليم: يوم الاستلام أو والسيارة مع العميل. الإرجاع: والسيارة مع العميل أو بعد ما رجعت.
    public function canInspect(InspectionType $type): bool
    {
        if ($this->inspection($type) !== null) {
            return false;
        }

        return match ($type) {
            InspectionType::Pickup => $this->canBePickedUp() || $this->isActive(),
            InspectionType::Return => $this->isActive() || $this->status === BookingStatus::Completed,
        };
    }

    // ===== البحث والفلترة (صفحة الحجوزات والتصدير) =====
    public function scopeFilter(Builder $query, ?string $search, ?string $status): Builder
    {
        return $query
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('customer', fn ($c) => $c->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"))
                        ->orWhereHas('car', fn ($c) => $c->where('plate_number', 'like', "%{$search}%"));
                });
            })
            ->when($status, fn ($query, $status) => $query->where('status', $status));
    }

    // ===== الحجوزات المتداخلة =====
    public function scopeOverlapping(Builder $query, int $carId, $start, $end): Builder
    {
        return $query->where('car_id', $carId)
            ->whereIn('status', BookingStatus::occupying())
            ->where('start_date', '<', $end)
            ->where('end_date', '>', $start);
    }

    // ===== حالة الحجز =====
    public function canBePickedUp(): bool
    {
        return $this->status === BookingStatus::Confirmed && $this->start_date->lte(today());
    }

    public function isConfirmed(): bool
    {
        return $this->status === BookingStatus::Confirmed;
    }

    public function isActive(): bool
    {
        return $this->status === BookingStatus::Active;
    }

    public function isCancelled(): bool
    {
        return $this->status === BookingStatus::Cancelled;
    }

    public function lateDays(): int
    {
        return today()->gt($this->end_date)
            ? (int) $this->end_date->diffInDays(today())
            : 0;
    }

    // ===== الحسابات المالية =====

    // كم دفع العميل؟ (نستخدموا المحسوب مسبقًا لو موجود، باش ما نكرروش الاستعلامات)
    public function paidAmount(): float
    {
        if (array_key_exists('payments_sum_amount', $this->attributes)) {
            return round((float) $this->attributes['payments_sum_amount'], 2);
        }

        if ($this->relationLoaded('payments')) {
            return round((float) $this->payments->sum('amount'), 2);
        }

        return round((float) $this->payments()->sum('amount'), 2);
    }

    // كم باقي عليه؟
    public function remainingAmount(): float
    {
        return round(max(0, (float) $this->total_amount - $this->paidAmount()), 2);
    }

    // ===== التأمين (العربون المسترد) =====

    public function hasDeposit(): bool
    {
        return (float) $this->deposit_amount > 0;
    }

    // التأمين لسه عندنا (ما تمّتش تسويته)
    public function depositIsHeld(): bool
    {
        return $this->hasDeposit() && $this->deposit_settled_at === null;
    }

    // نسوّوا التأمين بعد ما السيارة ترجع (الحجز مكتمل)
    public function canSettleDeposit(): bool
    {
        return $this->depositIsHeld() && $this->status === BookingStatus::Completed;
    }

    // المبلغ اللي يرجع للعميل
    public function depositRefund(): float
    {
        return round(max(0, (float) $this->deposit_amount - (float) $this->deposit_deducted), 2);
    }

    // شارة حالة الدفع: [النص، اللون]
    public function paymentBadge(): array
    {
        if ($this->paidAmount() <= 0) {
            return ['غير مدفوع', 'danger'];
        }

        if ($this->remainingAmount() > 0) {
            return ['مدفوع جزئيًا', 'warning'];
        }

        return ['مدفوع', 'success'];
    }
}
