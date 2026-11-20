<?php

namespace App\Enums;

// مراحل الحجز من البداية للنهاية
enum BookingStatus: string
{
    case Confirmed = 'confirmed';   // محجوز، والعميل لسه ما استلمش السيارة
    case Active    = 'active';      // السيارة مع العميل
    case Completed = 'completed';   // رجّع السيارة، والحجز انتهى
    case Cancelled = 'cancelled';   // ملغي

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'مؤكد',
            self::Active    => 'جارٍ',
            self::Completed => 'مكتمل',
            self::Cancelled => 'ملغي',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Confirmed => 'primary',
            self::Active    => 'warning',
            self::Completed => 'success',
            self::Cancelled => 'secondary',
        };
    }

    // الحالات اللي "تشغل" السيارة (تمنع حجز ثاني في نفس الفترة)
    public static function occupying(): array
    {
        return [self::Confirmed->value, self::Active->value];
    }
}
