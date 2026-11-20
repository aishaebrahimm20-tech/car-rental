<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'booking_id',
        'user_id',
        'amount',
        'method',
        'paid_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount'  => 'decimal:2',
            'method'  => PaymentMethod::class,
            'paid_at' => 'date',
        ];
    }

    // الدفعة تتبع حجز
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    // والموظف اللي استلمها
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
