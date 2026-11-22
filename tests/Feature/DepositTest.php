<?php

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
    $car = Car::factory()->create(['status' => CarStatus::Available, 'daily_rate' => 100]);
    $customer = Customer::factory()->create(['driving_license_expiry' => today()->addYear()]);

    $this->booking = Booking::forceCreate([
        'customer_id' => $customer->id,
        'car_id' => $car->id,
        'user_id' => $this->admin->id,
        'start_date' => today()->subDays(3)->toDateString(),
        'end_date' => today()->toDateString(),
        'days' => 3,
        'daily_rate' => 100,
        'total_amount' => 300,
        'deposit_amount' => 500,
        'status' => BookingStatus::Completed,
    ]);
});

it('يحفظ مبلغ التأمين عند إنشاء الحجز', function () {
    $car = Car::factory()->create(['status' => CarStatus::Available, 'daily_rate' => 100]);

    $this->actingAs($this->admin)->post('/bookings', [
        'customer_id' => $this->booking->customer_id,
        'car_id' => $car->id,
        'start_date' => today()->toDateString(),
        'end_date' => today()->addDays(2)->toDateString(),
        'deposit_amount' => 400,
    ])->assertSessionHasNoErrors();

    expect((float) Booking::latest('id')->first()->deposit_amount)->toBe(400.0);
});

it('يسوّي التأمين مع خصم ويحسب المسترد', function () {
    $this->actingAs($this->admin)
        ->post(route('bookings.deposit', $this->booking), ['deposit_deducted' => 120, 'deposit_notes' => 'خدش في الباب'])
        ->assertSessionHasNoErrors();

    $this->booking->refresh();
    expect($this->booking->deposit_settled_at)->not->toBeNull()
        ->and($this->booking->depositRefund())->toBe(380.0);
});

it('يرفض خصم أكبر من التأمين', function () {
    $this->actingAs($this->admin)
        ->post(route('bookings.deposit', $this->booking), ['deposit_deducted' => 600, 'deposit_notes' => 'x'])
        ->assertSessionHasErrors('deposit_deducted');

    expect($this->booking->fresh()->deposit_settled_at)->toBeNull();
});

it('يطلب سبب الخصم', function () {
    $this->actingAs($this->admin)
        ->post(route('bookings.deposit', $this->booking), ['deposit_deducted' => 50])
        ->assertSessionHasErrors('deposit_notes');
});

it('ما يسوّيش التأمين لحجز لسه جاري', function () {
    $this->booking->update(['status' => BookingStatus::Active]);

    $this->actingAs($this->admin)
        ->post(route('bookings.deposit', $this->booking), ['deposit_deducted' => 0]);

    expect($this->booking->fresh()->deposit_settled_at)->toBeNull();
});
