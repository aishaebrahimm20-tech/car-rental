<?php

namespace App\Enums;

// حالات السيارة الممكنة (قائمة ثابتة ما تتغيرش)
enum CarStatus: string
{
    case Available = 'available';
    case Rented = 'rented';
    case Maintenance = 'maintenance';

    // الاسم العربي للحالة (يظهر في الواجهة)
    public function label(): string
    {
        return match ($this) {
            self::Available => 'متاحة',
            self::Rented => 'مؤجرة',
            self::Maintenance => 'في الصيانة',
        };
    }

    // لون الشارة في Bootstrap لكل حالة
    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Rented => 'warning',
            self::Maintenance => 'danger',
        };
    }
}
