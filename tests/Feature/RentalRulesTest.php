<?php

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

// كل اختبار يبدأ بقاعدة بيانات فاضية ونظيفة
uses(RefreshDatabase::class);

// بيانات جاهزة قبل كل اختبار
beforeEach(function () {
    $this->admin    = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
    $this->car      = Car::factory()->create(['status' => CarStatus::Available, 'daily_rate' => 100]);
    $this->customer = Customer::factory()->create(['driving_license_expiry' => today()->addYear()]);
});

// بيانات حجز افتراضي: 3 أيام تبدأ اليوم
function bookingData(array $overrides = []): array
{
    return array_merge([
        'customer_id' => test()->customer->id,
        'car_id'      => test()->car->id,
        'start_date'  => today()->toDateString(),
        'end_date'    => today()->addDays(3)->toDateString(),
    ], $overrides);
}

it('يحوّل الزائر لصفحة تسجيل الدخول', function () {
    $this->get('/')->assertRedirect('/login');
});

it('ينشئ حجزًا ويحسب المبلغ بشكل صحيح', function () {
    $this->actingAs($this->admin)->post('/bookings', bookingData())->assertSessionHasNoErrors();

    $booking = Booking::first();

    expect($booking->days)->toBe(3)
        ->and((float) $booking->total_amount)->toBe(300.0)
        ->and($booking->status)->toBe(BookingStatus::Confirmed);
});

it('يرفض حجز سيارة محجوزة في نفس الفترة', function () {
    $this->actingAs($this->admin)->post('/bookings', bookingData());

    $this->actingAs($this->admin)
        ->post('/bookings', bookingData([
            'start_date' => today()->addDay()->toDateString(),
            'end_date'   => today()->addDays(5)->toDateString(),
        ]))
        ->assertSessionHasErrors('car_id');

    expect(Booking::count())->toBe(1);
});

it('يسمح بحجز يبدأ يوم انتهاء الحجز السابق', function () {
    $this->actingAs($this->admin)->post('/bookings', bookingData());

    $this->actingAs($this->admin)
        ->post('/bookings', bookingData([
            'start_date' => today()->addDays(3)->toDateString(),
            'end_date'   => today()->addDays(5)->toDateString(),
        ]))
        ->assertSessionHasNoErrors();

    expect(Booking::count())->toBe(2);
});

it('يرفض الحجز لعميل رخصته تنتهي قبل نهاية الحجز', function () {
    $this->customer->update(['driving_license_expiry' => today()->addDay()]);

    $this->actingAs($this->admin)
        ->post('/bookings', bookingData())
        ->assertSessionHasErrors('customer_id');
});

it('يرفض دفعة أكبر من المبلغ المتبقي', function () {
    $this->actingAs($this->admin)->post('/bookings', bookingData());
    $booking = Booking::first();

    $this->actingAs($this->admin)
        ->post("/bookings/{$booking->id}/payments", [
            'amount'  => 500,
            'method'  => 'cash',
            'paid_at' => today()->toDateString(),
        ])
        ->assertSessionHasErrors('amount');

    expect($booking->payments()->count())->toBe(0);
});

it('يمنع إلغاء حجز عليه دفعات', function () {
    $this->actingAs($this->admin)->post('/bookings', bookingData());
    $booking = Booking::first();

    $this->actingAs($this->admin)->post("/bookings/{$booking->id}/payments", [
        'amount'  => 100,
        'method'  => 'cash',
        'paid_at' => today()->toDateString(),
    ]);

    $this->actingAs($this->admin)
        ->post("/bookings/{$booking->id}/cancel")
        ->assertSessionHas('error');

    expect($booking->fresh()->status)->toBe(BookingStatus::Confirmed);
});

it('يمنع الموظف من حذف سيارة', function () {
    $employee = User::factory()->create(['role' => UserRole::Employee, 'is_active' => true]);

    $this->actingAs($employee)
        ->delete("/cars/{$this->car->id}")
        ->assertForbidden();
});
