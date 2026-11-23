<?php

namespace App\Models;

use App\Enums\MaintenanceType;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceRecord extends Model
{
    use RecordsActivity;

    // التنبيه قبل الموعد بكم يوم وكم كيلو
    public const WARN_DAYS = 7;

    public const WARN_KM = 500;

    protected $fillable = [
        'car_id',
        'user_id',
        'type',
        'description',
        'cost',
        'mileage',
        'performed_at',
        'garage',
        'next_due_date',
        'next_due_mileage',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => MaintenanceType::class,
            'cost' => 'decimal:2',
            'mileage' => 'integer',
            'performed_at' => 'date',
            'next_due_date' => 'date',
            'next_due_mileage' => 'integer',
        ];
    }

    /** @return BelongsTo<Car, $this> */
    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * الصيانات اللي موعدها الجاي قرّب أو فات:
     * - آخر صيانة من نفس النوع لنفس السيارة (لو تدارت صيانة أحدث، القديمة خلاص)
     * - والتاريخ خلال أسبوع، أو العداد باقيله أقل من 500 كم
     */
    public function scopeDueSoon(Builder $query): Builder
    {
        return $query
            ->join('cars', 'cars.id', '=', 'maintenance_records.car_id')
            ->whereNull('cars.deleted_at')
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('maintenance_records as newer')
                    ->whereColumn('newer.car_id', 'maintenance_records.car_id')
                    ->whereColumn('newer.type', 'maintenance_records.type')
                    ->where(function ($q) {
                        $q->whereColumn('newer.performed_at', '>', 'maintenance_records.performed_at')
                            ->orWhere(fn ($q2) => $q2->whereColumn('newer.performed_at', 'maintenance_records.performed_at')
                                ->whereColumn('newer.id', '>', 'maintenance_records.id'));
                    });
            })
            ->where(function ($q) {
                $q->whereDate('maintenance_records.next_due_date', '<=', today()->addDays(self::WARN_DAYS))
                    ->orWhereRaw('maintenance_records.next_due_mileage <= cars.mileage + ?', [self::WARN_KM]);
            })
            ->select('maintenance_records.*');
    }

    // فات الموعد فعلًا (مش بس قرّب)؟
    public function isOverdue(): bool
    {
        return ($this->next_due_date && $this->next_due_date->lt(today()))
            || ($this->next_due_mileage && $this->car && $this->car->mileage >= $this->next_due_mileage);
    }

    // وصف الموعد الجاي: "2026-12-01 أو 45,000 كم"
    public function nextDueLabel(): ?string
    {
        $parts = [];
        if ($this->next_due_date) {
            $parts[] = $this->next_due_date->format('Y-m-d');
        }
        if ($this->next_due_mileage) {
            $parts[] = number_format($this->next_due_mileage).' كم';
        }

        return $parts ? implode(' أو ', $parts) : null;
    }

    // ===== سجل العمليات =====
    public function activityEvents(): array
    {
        return ['created', 'deleted'];
    }

    public function activityLabel(): string
    {
        return 'صيانة "'.$this->type->label().'" للسيارة '.$this->car->brand.' '.$this->car->model
            .' ('.$this->car->plate_number.') بتكلفة '.number_format((float) $this->cost, 2).' '.config('company.currency');
    }
}
