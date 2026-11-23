<?php

use App\Enums\CarStatus;
use App\Enums\MaintenanceType;
use App\Enums\UserRole;
use App\Models\Car;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
    $this->employee = User::factory()->create(['role' => UserRole::Employee, 'is_active' => true]);
    $this->car = Car::factory()->create(['status' => CarStatus::Available, 'mileage' => 20000]);
});

function maintenanceData(array $overrides = []): array
{
    return array_merge([
        'type' => MaintenanceType::OilChange->value,
        'description' => 'زيت + فلتر',
        'cost' => 150,
        'mileage' => 21000,
        'performed_at' => today()->toDateString(),
        'garage' => 'ورشة الهضبة',
        'next_due_mileage' => 26000,
    ], $overrides);
}

it('يسجّل صيانة ويحدّث عداد السيارة', function () {
    $this->actingAs($this->employee)
        ->post(route('cars.maintenance.store', $this->car), maintenanceData())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('cars.maintenance', $this->car));

    expect(MaintenanceRecord::count())->toBe(1)
        ->and($this->car->fresh()->mileage)->toBe(21000);
});

it('يحط السيارة في الورشة ويرجّعها', function () {
    $this->actingAs($this->employee)
        ->post(route('cars.maintenance.store', $this->car), maintenanceData(['in_workshop' => 1]));
    expect($this->car->fresh()->status)->toBe(CarStatus::Maintenance);

    $this->actingAs($this->employee)->post(route('cars.release', $this->car));
    expect($this->car->fresh()->status)->toBe(CarStatus::Available);
});

it('يرفض موعد جاي أقل من العداد', function () {
    $this->actingAs($this->employee)
        ->post(route('cars.maintenance.store', $this->car), maintenanceData(['next_due_mileage' => 15000]))
        ->assertSessionHasErrors('next_due_mileage');
});

it('ينبّه على الصيانة اللي قرّب موعدها، وينسى القديمة لو تدارت أحدث', function () {
    $old = MaintenanceRecord::forceCreate([
        'car_id' => $this->car->id, 'user_id' => $this->admin->id, 'type' => MaintenanceType::OilChange,
        'description' => 'قديمة', 'cost' => 100, 'mileage' => 15000, 'performed_at' => today()->subMonths(4),
        'next_due_mileage' => 20200,   // باقي 200 كم ← لازم تنبيه
    ]);

    expect(MaintenanceRecord::dueSoon()->pluck('maintenance_records.id')->all())->toBe([$old->id]);

    $this->actingAs($this->admin)->get(route('dashboard'))->assertSee('صيانات موعدها قرّب');

    // تغيير زيت جديد ← التنبيه يختفي
    MaintenanceRecord::forceCreate([
        'car_id' => $this->car->id, 'user_id' => $this->admin->id, 'type' => MaintenanceType::OilChange,
        'description' => 'جديدة', 'cost' => 150, 'mileage' => 20000, 'performed_at' => today(),
        'next_due_mileage' => 25000,
    ]);

    expect(MaintenanceRecord::dueSoon()->count())->toBe(0);
});

it('يعرض الصفحات، والحذف للمدير بس', function () {
    $this->actingAs($this->employee)->post(route('cars.maintenance.store', $this->car), maintenanceData());
    $record = MaintenanceRecord::first();

    $this->actingAs($this->employee)->get(route('maintenance.index'))->assertOk()->assertSee('زيت + فلتر');
    $this->actingAs($this->employee)->get(route('cars.maintenance', $this->car))->assertOk();

    $this->actingAs($this->employee)->delete(route('maintenance.destroy', $record))->assertForbidden();
    $this->actingAs($this->admin)->delete(route('maintenance.destroy', $record))->assertRedirect();
    expect(MaintenanceRecord::count())->toBe(0);
});

it('التقارير تحسب الصيانة والصافي', function () {
    $this->actingAs($this->employee)->post(route('cars.maintenance.store', $this->car), maintenanceData(['cost' => 250]));

    $this->actingAs($this->admin)->get(route('reports.index'))
        ->assertOk()
        ->assertSee('مصاريف الصيانة في الفترة')
        ->assertSee('250.00');
});
