<?php

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true, 'password' => 'Secret@123']);
    $this->employee = User::factory()->create(['role' => UserRole::Employee, 'is_active' => true]);
    ActivityLog::query()->delete();   // نبدوا بسجل فاضي
});

it('يسجّل تعديل سيارة مع القيمة القديمة والجديدة', function () {
    $car = Car::factory()->create(['daily_rate' => 150, 'status' => CarStatus::Available]);

    $this->actingAs($this->admin)->put(route('cars.update', $car), [
        ...$car->only(['brand', 'model', 'year', 'plate_number', 'color', 'mileage', 'notes']),
        'daily_rate' => 180,
        'status' => CarStatus::Available->value,
    ])->assertSessionHasNoErrors();

    $log = ActivityLog::where('event', 'updated')->first();

    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->description)->toContain($car->plate_number)
        ->and($log->changes['سعر اليوم'])->toBe(['old' => '150.00', 'new' => '180.00']);
});

it('ما يسجّلش كلمة المرور نفسها', function () {
    $this->actingAs($this->admin)->put(route('users.update', $this->employee), [
        'name' => $this->employee->name,
        'email' => $this->employee->email,
        'role' => UserRole::Employee->value,
        'is_active' => 1,
        'password' => 'NewPass@2026',
        'password_confirmation' => 'NewPass@2026',
    ]);

    $log = ActivityLog::where('event', 'updated')->first();

    expect($log->changes['كلمة المرور'])->toBe(['old' => null, 'new' => '(تم تغييرها)'])
        ->and(json_encode($log->changes))->not->toContain('NewPass');
});

it('يسجّل تسليم واستلام السيارة بوصف واحد واضح', function () {
    $car = Car::factory()->create(['status' => CarStatus::Available, 'mileage' => 5000, 'daily_rate' => 100]);
    $customer = Customer::factory()->create(['driving_license_expiry' => today()->addYear()]);
    $booking = Booking::forceCreate([
        'customer_id' => $customer->id, 'car_id' => $car->id, 'user_id' => $this->employee->id,
        'start_date' => today(), 'end_date' => today()->addDays(2), 'days' => 2,
        'daily_rate' => 100, 'total_amount' => 200, 'status' => BookingStatus::Confirmed,
    ]);
    ActivityLog::query()->delete();

    $this->actingAs($this->employee)->post(route('bookings.pickup', $booking), ['pickup_mileage' => 5000]);
    $this->actingAs($this->employee)->post(route('bookings.return', $booking), ['return_mileage' => 5350]);

    // ما فيش سطور "عدّل السيارة" زايدة، بس التسليم والاستلام
    expect(ActivityLog::pluck('event')->all())->toBe(['pickup', 'return'])
        ->and(ActivityLog::where('event', 'return')->first()->description)->toContain('قطعت 350 كم')
        ->and($booking->activities()->count())->toBe(2);

    $this->actingAs($this->employee)->get(route('bookings.show', $booking))->assertSee('سجل الحجز');
});

it('يسجّل محاولات الدخول الفاشلة والناجحة', function () {
    $this->post('/login', ['email' => $this->admin->email, 'password' => 'wrong-password']);
    $this->post('/login', ['email' => $this->admin->email, 'password' => 'Secret@123']);

    expect(ActivityLog::where('event', 'login_failed')->first()->description)->toContain($this->admin->email)
        ->and(ActivityLog::where('event', 'login')->first()->user_id)->toBe($this->admin->id);
});

it('صفحة السجل للمدير بس', function () {
    $this->actingAs($this->employee)->get(route('activity.index'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('activity.index'))->assertOk()->assertSee('سجل العمليات');
});
