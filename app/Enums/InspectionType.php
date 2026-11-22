<?php

namespace App\Enums;

// نوع فحص السيارة: عند تسليمها للعميل، أو عند إرجاعها
enum InspectionType: string
{
    case Pickup = 'pickup';
    case Return = 'return';

    public function label(): string
    {
        return match ($this) {
            self::Pickup => 'فحص التسليم',
            self::Return => 'فحص الإرجاع',
        };
    }

    // وصف قصير يبان تحت العنوان
    public function hint(): string
    {
        return match ($this) {
            self::Pickup => 'حالة السيارة قبل ما تطلع مع العميل',
            self::Return => 'حالة السيارة لما رجعت من العميل',
        };
    }
}
