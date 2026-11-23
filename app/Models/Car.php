<?php

namespace App\Models;

use App\Enums\CarStatus;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    // سجل الصيانة (الأحدث أولًا)
    /** @return HasMany<MaintenanceRecord, $this> */
    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class)->latest('performed_at')->latest('id');
    }

    // البحث والفلترة (صفحة السيارات والتصدير)
    public function scopeFilter(Builder $query, ?string $search, ?string $status): Builder
    {
        return $query
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('plate_number', 'like', "%{$search}%");
                });
            })
            ->when($status, fn ($query, $status) => $query->where('status', $status));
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
