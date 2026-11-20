<?php

use App\Enums\CarStatus;
use App\Models\Car;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CarController;

// الصفحة الرئيسية: لوحة التحكم
Route::get('/', function () {
    $stats = [
        // أرقام حقيقية من قاعدة البيانات
        ['title' => 'إجمالي السيارات', 'value' => Car::count(), 'icon' => 'bi-car-front', 'color' => 'primary'],
        ['title' => 'سيارات متاحة', 'value' => Car::where('status', CarStatus::Available)->count(), 'icon' => 'bi-check-circle', 'color' => 'success'],

        // مؤقتة لين ننشئوا جداول الحجوزات والعملاء
        ['title' => 'حجوزات اليوم', 'value' => 0, 'icon' => 'bi-calendar-check', 'color' => 'warning'],
        ['title' => 'العملاء', 'value' => 0, 'icon' => 'bi-people', 'color' => 'info'],
    ];

    return view('dashboard', ['stats' => $stats]);
})->name('dashboard');
// السيارات (حاليًا صفحة القائمة بس)
Route::resource('cars', CarController::class)->only(['index', 'create', 'store']);