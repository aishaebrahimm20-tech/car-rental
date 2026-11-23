<?php

namespace App\Models;

use App\Enums\CarStatus;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Car extends Model
{
    use HasFactory, RecordsActivity, SoftDeletes;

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

    // ===== سجل العمليات =====
    public function activityLabel(): string
    {
        return "السيارة {$this->brand} {$this->model} ({$this->plate_number})";
    }

    public function activityFields(): array
    {
        return [
            'brand' => 'الماركة',
            'model' => 'الموديل',
            'year' => 'سنة الصنع',
            'plate_number' => 'رقم اللوحة',
            'color' => 'اللون',
            'daily_rate' => 'سعر اليوم',
            'status' => 'الحالة',
            'mileage' => 'العداد',
            'notes' => 'الملاحظات',
        ];
    }
}
