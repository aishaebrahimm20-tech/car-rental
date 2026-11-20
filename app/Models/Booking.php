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
    ];

    protected function casts(): array
    {
        return [
            'start_date'   => 'date',
            'end_date'     => 'date',
            'days'         => 'integer',
            'daily_rate'   => 'decimal:2',
            'total_amount' => 'decimal:2',
            'status'       => BookingStatus::class,
        ];
    }

    // ===== العلاقات =====

    // الحجز "يتبع" عميل (withTrashed: يظهر حتى لو العميل محذوف حذف ناعم)
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    // الحجز يتبع سيارة
    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class)->withTrashed();
    }

    // الحجز يتبع الموظف اللي سجّله
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ===== البحث عن الحجوزات المتداخلة =====
    // حجزين يتداخلوا لو: الجديد يبدأ قبل ما القديم يخلص، ويخلص بعد ما القديم يبدأ
    public function scopeOverlapping(Builder $query, int $carId, $start, $end): Builder
    {
        return $query->where('car_id', $carId)
            ->whereIn('status', BookingStatus::occupying())
            ->where('start_date', '<', $end)
            ->where('end_date', '>', $start);
    }
}
