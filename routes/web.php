<?php

use Illuminate\Support\Facades\Route;

// الصفحة الرئيسية: لوحة التحكم
Route::get('/', function () {
    // بيانات مؤقتة (لاحقًا نجيبوها من قاعدة البيانات)
    $stats = [
        ['title' => 'إجمالي السيارات', 'value' => 0, 'icon' => 'bi-car-front',      'color' => 'primary'],
        ['title' => 'سيارات متاحة',    'value' => 0, 'icon' => 'bi-check-circle',   'color' => 'success'],
        ['title' => 'حجوزات اليوم',    'value' => 0, 'icon' => 'bi-calendar-check', 'color' => 'warning'],
        ['title' => 'العملاء',         'value' => 0, 'icon' => 'bi-people',         'color' => 'info'],
    ];

    return view('dashboard', ['stats' => $stats]);
})->name('dashboard');
