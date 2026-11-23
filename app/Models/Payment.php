<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use RecordsActivity;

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
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'paid_at' => 'date',
        ];
    }

    // ===== سجل العمليات: الإضافة والحذف بس (الدفعات ما تتعدّلش) =====
    public function activityEvents(): array
    {
        return ['created', 'deleted'];
    }

    public function activityLabel(): string
    {
        return 'دفعة '.number_format((float) $this->amount, 2).' '.config('company.currency')
            .' ('.$this->method->label().') للحجز #'.$this->booking_id;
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
