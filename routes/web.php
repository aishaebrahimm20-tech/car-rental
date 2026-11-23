<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BookingContractController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ===== صفحات الزوار =====
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

// ===== الصفحات المحمية =====
Route::middleware('auth')->group(function () {

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // لوحة التحكم
    Route::get('/', DashboardController::class)->name('dashboard');

    // السيارات والعملاء
    Route::resource('cars', CarController::class)->except(['show']);
    Route::resource('customers', CustomerController::class)->except(['show']);

    // الحجوزات
    Route::resource('bookings', BookingController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('bookings/{booking}/pickup', [BookingController::class, 'pickUp'])->name('bookings.pickup');
    Route::post('bookings/{booking}/return', [BookingController::class, 'returnCar'])->name('bookings.return');
    Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('bookings/{booking}/deposit', [BookingController::class, 'settleDeposit'])->name('bookings.deposit');
    Route::get('bookings/{booking}/contract', BookingContractController::class)->name('bookings.contract');

    // فحص السيارة بالصور (تسليم وإرجاع)
    Route::get('bookings/{booking}/inspections', [InspectionController::class, 'index'])->name('inspections.index');
    Route::get('bookings/{booking}/inspections/{type}/create', [InspectionController::class, 'create'])->name('inspections.create');
    Route::post('bookings/{booking}/inspections/{type}', [InspectionController::class, 'store'])->name('inspections.store');
    Route::get('inspection-photos/{photo}', [InspectionController::class, 'photo'])->name('inspections.photo');

    // المدفوعات
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('bookings/{booking}/payments', [PaymentController::class, 'store'])->name('bookings.payments.store');
    Route::get('bookings/{booking}/payments/{payment}/receipt', PaymentReceiptController::class)
        ->name('bookings.payments.receipt')
        ->scopeBindings();
    Route::delete('bookings/{booking}/payments/{payment}', [PaymentController::class, 'destroy'])
        ->name('bookings.payments.destroy')
        ->scopeBindings();

    // للمدير بس
    Route::middleware('can:admin')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::delete('bookings/{booking}/inspections/{inspection}', [InspectionController::class, 'destroy'])
            ->name('inspections.destroy')
            ->scopeBindings();
    });
});
