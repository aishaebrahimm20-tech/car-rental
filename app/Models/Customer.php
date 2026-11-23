<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, RecordsActivity, SoftDeletes;

    protected $fillable = [
        'full_name',
        'phone',
        'email',
        'national_id',
        'passport_number',
        'driving_license_number',
        'driving_license_expiry',
        'date_of_birth',
        'address',
        'notes',
    ];

    // تحويل التواريخ لكائنات تاريخ (باش نقدروا نقارنوها وننسقوها)
    protected function casts(): array
    {
        return [
            'driving_license_expiry' => 'date',
            'date_of_birth' => 'date',
        ];
    }

    // ===== سجل العمليات =====
    public function activityLabel(): string
    {
        return "العميل {$this->full_name}";
    }

    public function activityFields(): array
    {
        return [
            'full_name' => 'الاسم',
            'phone' => 'الهاتف',
            'email' => 'البريد',
            'national_id' => 'الرقم الوطني',
            'passport_number' => 'رقم الجواز',
            'driving_license_number' => 'رقم الرخصة',
            'driving_license_expiry' => 'انتهاء الرخصة',
            'date_of_birth' => 'تاريخ الميلاد',
            'address' => 'العنوان',
            'notes' => 'الملاحظات',
        ];
    }

    // هل رخصة القيادة منتهية؟ (لو تنتهي اليوم، تبقى صالحة لآخر اليوم)
    public function licenseIsExpired(): bool
    {
        return $this->driving_license_expiry->lt(today());
    }
}
