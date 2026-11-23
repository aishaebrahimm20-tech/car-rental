<?php

namespace App\Enums;

// أنواع الصيانة
enum MaintenanceType: string
{
    case OilChange = 'oil_change';
    case Service = 'service';
    case Tires = 'tires';
    case Brakes = 'brakes';
    case Battery = 'battery';
    case Repair = 'repair';
    case Bodywork = 'bodywork';
    case TechnicalCheck = 'technical_check';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::OilChange => 'تغيير زيت وفلتر',
            self::Service => 'صيانة دورية',
            self::Tires => 'إطارات',
            self::Brakes => 'فرامل',
            self::Battery => 'بطارية',
            self::Repair => 'إصلاح عطل',
            self::Bodywork => 'سمكرة ودهان',
            self::TechnicalCheck => 'فحص فني / ترخيص',
            self::Other => 'أخرى',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::OilChange => 'bi-droplet-half',
            self::Service => 'bi-tools',
            self::Tires => 'bi-circle',
            self::Brakes => 'bi-sign-stop',
            self::Battery => 'bi-battery-charging',
            self::Repair => 'bi-wrench-adjustable',
            self::Bodywork => 'bi-brush',
            self::TechnicalCheck => 'bi-clipboard-check',
            self::Other => 'bi-three-dots',
        };
    }

    // الموعد الجاي المقترح: [كم كيلو، كم شهر] (المستخدم يقدر يغيّره)
    /** @return array{0: ?int, 1: ?int} */
    public function suggestedInterval(): array
    {
        return match ($this) {
            self::OilChange => [5000, 6],
            self::Service => [10000, 12],
            self::Tires => [40000, null],
            self::Brakes => [20000, null],
            self::Battery => [null, 24],
            self::TechnicalCheck => [null, 12],
            default => [null, null],
        };
    }
}
