<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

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
            'date_of_birth'          => 'date',
        ];
    }

    // هل رخصة القيادة منتهية؟ (لو تنتهي اليوم، تبقى صالحة لآخر اليوم)
    public function licenseIsExpired(): bool
    {
        return $this->driving_license_expiry->lt(today());
    }
}
