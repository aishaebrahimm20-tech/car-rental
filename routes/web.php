<?php

use App\Enums\CarStatus;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\CustomerController;
use App\Models\Car;
use App\Models\Customer;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;



// ===== صفحات الزوار (اللي ما سجلوش دخول) =====
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1'); // 5 محاولات في الدقيقة بس
});

// ===== الصفحات المحمية (لازم تسجيل دخول) =====
Route::middleware('auth')->group(function () {

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // لوحة التحكم
    Route::get('/', function () {
        $stats = [
            ['title' => 'إجمالي السيارات', 'value' => Car::count(), 'icon' => 'bi-car-front', 'color' => 'primary'],
            ['title' => 'سيارات متاحة', 'value' => Car::where('status', CarStatus::Available)->count(), 'icon' => 'bi-check-circle', 'color' => 'success'],
            ['title' => 'حجوزات اليوم', 'value' => 0, 'icon' => 'bi-calendar-check', 'color' => 'warning'],
            ['title' => 'العملاء', 'value' => Customer::count(), 'icon' => 'bi-people', 'color' => 'info'],
        ];

        return view('dashboard', ['stats' => $stats]);
    })->name('dashboard');

    Route::resource('cars', CarController::class)->except(['show']);
    Route::resource('customers', CustomerController::class)->except(['show']);
    // المستخدمون (للمدير بس)
    Route::middleware('can:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
    });
});
