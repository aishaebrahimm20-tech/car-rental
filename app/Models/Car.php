<?php

namespace App\Models;

use App\Enums\CarStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Car extends Model
{
    use HasFactory, SoftDeletes;

    // الأعمدة المسموح تعبئتها من النماذج (حماية أمنية)
    protected $fillable = [
        'brand',
        'model',
        'year',
        'plate_number',
        'color',
        'daily_rate',
        'status',
        'mileage',
        'notes',
    ];

    // تحويل القيم تلقائيًا للنوع الصحيح
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'daily_rate' => 'decimal:2',
            'status' => CarStatus::class,
            'mileage' => 'integer',
        ];
    }
}
