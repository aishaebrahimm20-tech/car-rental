<?php

namespace App\Enums;

// طرق الدفع المتاحة
enum PaymentMethod: string
{
    case Cash     = 'cash';
    case Card     = 'card';
    case Transfer = 'transfer';
    case Cheque   = 'cheque';

    public function label(): string
    {
        return match ($this) {
            self::Cash     => 'نقدًا',
            self::Card     => 'بطاقة مصرفية',
            self::Transfer => 'تحويل مصرفي',
            self::Cheque   => 'صك',
        };
    }
}
