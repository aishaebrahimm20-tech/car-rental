<?php

use App\Enums\CarStatus;
use App\Http\Controllers\CarController;
use App\Http\Controllers\CustomerController;
use App\Models\Car;
use App\Models\Customer;
use Illuminate\Support\Facades\Route;

// الصفحة الرئيسية: لوحة التحكم
Route::get('/', function () {
    $stats = [
        ['title' => 'إجمالي السيارات', 'value' => Car::count(), 'icon' => 'bi-car-front', 'color' => 'primary'],
        ['title' => 'سيارات متاحة', 'value' => Car::where('status', CarStatus::Available)->count(), 'icon' => 'bi-check-circle', 'color' => 'success'],
        // مؤقتة لين ننشئوا الحجوزات
        ['title' => 'حجوزات اليوم', 'value' => 0, 'icon' => 'bi-calendar-check', 'color' => 'warning'],
        ['title' => 'العملاء', 'value' => Customer::count(), 'icon' => 'bi-people', 'color' => 'info'],
    ];

    return view('dashboard', ['stats' => $stats]);
})->name('dashboard');

// السيارات
Route::resource('cars', CarController::class)->except(['show']);

// العملاء
Route::resource('customers', CustomerController::class)->except(['show']);
