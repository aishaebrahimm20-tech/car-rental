<?php

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\UserController;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\BookingContractController;
// ===== صفحات الزوار =====
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

// ===== الصفحات المحمية =====
Route::middleware('auth')->group(function () {

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // لوحة التحكم
    Route::get('/', function () {
        $stats = [
            ['title' => 'إجمالي السيارات', 'value' => Car::count(), 'icon' => 'bi-car-front', 'color' => 'primary'],
            ['title' => 'سيارات متاحة', 'value' => Car::where('status', CarStatus::Available)->count(), 'icon' => 'bi-check-circle', 'color' => 'success'],
            [
                'title' => 'حجوزات تبدأ اليوم',
                'value' => Booking::whereDate('start_date', today())
                    ->whereIn('status', BookingStatus::occupying())->count(),
                'icon' => 'bi-calendar-check',
                'color' => 'warning'
            ],
            ['title' => 'العملاء', 'value' => Customer::count(), 'icon' => 'bi-people', 'color' => 'info'],
        ];

        return view('dashboard', ['stats' => $stats]);
    })->name('dashboard');

    Route::resource('cars', CarController::class)->except(['show']);
    Route::resource('customers', CustomerController::class)->except(['show']);
    Route::resource('bookings', BookingController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('bookings/{booking}/pickup', [BookingController::class, 'pickUp'])->name('bookings.pickup');
    Route::post('bookings/{booking}/return', [BookingController::class, 'returnCar'])->name('bookings.return');
    Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel'); // المدفوعات
    Route::post('bookings/{booking}/payments', [PaymentController::class, 'store'])->name('bookings.payments.store');
    Route::delete('bookings/{booking}/payments/{payment}', [PaymentController::class, 'destroy'])
        ->name('bookings.payments.destroy')
        ->scopeBindings();   // يتأكد إن الدفعة تتبع "نفس" الحجز

    // للمدير بس
    Route::middleware('can:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
    });
});
