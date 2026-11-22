<?php

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->employee = User::factory()->create(['role' => UserRole::Employee, 'is_active' => true]);
    $car = Car::factory()->create(['status' => CarStatus::Available, 'daily_rate' => 150]);
    $customer = Customer::factory()->create(['driving_license_expiry' => today()->addYear()]);

    $this->booking = Booking::forceCreate([
        'customer_id' => $customer->id,
        'car_id' => $car->id,
        'user_id' => $this->employee->id,
        'start_date' => today()->toDateString(),
        'end_date' => today()->addDays(3)->toDateString(),
        'days' => 3,
        'daily_rate' => 150,
        'total_amount' => 450,
        'status' => BookingStatus::Confirmed,
    ]);
});

it('يسجّل دفعة ويوري زر طباعة الإيصال', function () {
    $this->actingAs($this->employee)
        ->post(route('bookings.payments.store', $this->booking), [
            'amount' => 200,
            'method' => PaymentMethod::Cash->value,
            'paid_at' => today()->toDateString(),
        ])
        ->assertSessionHas('receipt');

    $this->actingAs($this->employee)
        ->get(route('bookings.show', $this->booking))
        ->assertSee('طباعة الإيصال');
});

it('يطبع الإيصال بالمبلغ كتابة والمتبقي الصحيح وقت الدفعة', function () {
    $first = Payment::forceCreate([
        'booking_id' => $this->booking->id, 'user_id' => $this->employee->id,
        'amount' => 200, 'method' => PaymentMethod::Cash, 'paid_at' => today()->subDay(),
    ]);
    Payment::forceCreate([
        'booking_id' => $this->booking->id, 'user_id' => $this->employee->id,
        'amount' => 250, 'method' => PaymentMethod::Card, 'paid_at' => today(),
    ]);

    // إيصال الدفعة الأولى: المدفوع 200 والمتبقي 250 (حتى لو انطبع بعد الدفعة الثانية)
    $this->actingAs($this->employee)
        ->get(route('bookings.payments.receipt', [$this->booking, $first]))
        ->assertOk()
        ->assertSee('R-'.str_pad((string) $first->id, 6, '0', STR_PAD_LEFT))
        ->assertSee('فقط مائتان دينار ليبي لا غير')
        ->assertSee('250.00')
        ->assertSee('نسخة العميل')
        ->assertSee('نسخة الشركة');
});

it('ما يطبعش إيصال دفعة من حجز ثاني', function () {
    $otherBooking = $this->booking->replicate();
    $otherBooking->save();
    $payment = Payment::forceCreate([
        'booking_id' => $otherBooking->id, 'user_id' => $this->employee->id,
        'amount' => 100, 'method' => PaymentMethod::Cash, 'paid_at' => today(),
    ]);

    $this->actingAs($this->employee)
        ->get(route('bookings.payments.receipt', [$this->booking, $payment]))
        ->assertNotFound();
});
