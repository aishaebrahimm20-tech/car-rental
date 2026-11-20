<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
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
    ];

    protected function casts(): array
    {
        return [
            'start_date'     => 'date',
            'end_date'       => 'date',
            'days'           => 'integer',
            'daily_rate'     => 'decimal:2',
            'total_amount'   => 'decimal:2',
            'status'         => BookingStatus::class,
            'pickup_mileage' => 'integer',
            'return_mileage' => 'integer',
            'picked_up_at'   => 'datetime',
            'returned_at'    => 'datetime',
            'cancelled_at'   => 'datetime',
        ];
    }

    // ===== العلاقات =====
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ===== الحجوزات المتداخلة =====
    public function scopeOverlapping(Builder $query, int $carId, $start, $end): Builder
    {
        return $query->where('car_id', $carId)
            ->whereIn('status', BookingStatus::occupying())
            ->where('start_date', '<', $end)
            ->where('end_date', '>', $start);
    }

    // ===== أسئلة عن حالة الحجز =====

    // هل نقدروا نسلّموا السيارة الآن؟ (مؤكد + جا يوم الاستلام)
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

    // كم يوم تأخر العميل في الإرجاع؟
    public function lateDays(): int
    {
        return today()->gt($this->end_date)
            ? (int) $this->end_date->diffInDays(today())
            : 0;
    }
}
