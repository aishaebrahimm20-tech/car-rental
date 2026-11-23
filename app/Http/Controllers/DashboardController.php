<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use App\Models\MaintenanceRecord;
use App\Models\Payment;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $stats = [
            ['title' => 'إجمالي السيارات', 'value' => Car::count(), 'icon' => 'bi-car-front', 'color' => 'primary'],
            ['title' => 'سيارات متاحة', 'value' => Car::where('status', CarStatus::Available->value)->count(), 'icon' => 'bi-check-circle', 'color' => 'success'],
            ['title' => 'سيارات مع العملاء', 'value' => Car::where('status', CarStatus::Rented->value)->count(), 'icon' => 'bi-key', 'color' => 'warning'],
        ];

        // البطاقة الرابعة: الإيرادات للمدير، وعدد العملاء للموظف
        if (auth()->user()->isAdmin()) {
            $revenue = Payment::whereBetween('paid_at', [now()->startOfMonth()->toDateString(), now()->toDateString()])->sum('amount');
            $stats[] = ['title' => 'إيرادات هذا الشهر', 'value' => number_format($revenue, 2).' '.config('company.currency'), 'icon' => 'bi-cash-stack', 'color' => 'info'];
        } else {
            $stats[] = ['title' => 'العملاء', 'value' => Customer::count(), 'icon' => 'bi-people', 'color' => 'info'];
        }

        return view('dashboard', [
            'stats' => $stats,

            // سيارات لازم تتسلّم للعملاء اليوم
            'todayPickups' => Booking::with(['customer', 'car'])
                ->where('status', BookingStatus::Confirmed->value)
                ->whereDate('start_date', today())
                ->get(),

            // سيارات لازم ترجع اليوم
            'todayReturns' => Booking::with(['customer', 'car'])
                ->where('status', BookingStatus::Active->value)
                ->whereDate('end_date', today())
                ->get(),

            // سيارات متأخرة عن موعد الإرجاع ⚠️
            'overdue' => Booking::with(['customer', 'car'])
                ->where('status', BookingStatus::Active->value)
                ->whereDate('end_date', '<', today())
                ->orderBy('end_date')
                ->get(),

            // صيانات موعدها قرّب أو فات 🔧
            'maintenanceDue' => MaintenanceRecord::dueSoon()->with('car')->orderBy('maintenance_records.next_due_date')->get(),

            // حجوزات فات موعد استلامها والعميل ما جاش (No-show) ⏰
            'noShows' => Booking::with(['customer', 'car'])
                ->where('status', BookingStatus::Confirmed->value)
                ->whereDate('start_date', '<', today())
                ->orderBy('start_date')
                ->get(),
        ]);
    }
}
