<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\MaintenanceRecord;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // الفترة (الافتراضي: من أول الشهر لليوم)
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'from.date' => 'تاريخ البداية غير صحيح.',
            'to.date' => 'تاريخ النهاية غير صحيح.',
            'to.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد تاريخ البداية.',
        ]);

        $from = Carbon::parse($request->query('from', now()->startOfMonth()->toDateString()))->toDateString();
        $to = Carbon::parse($request->query('to', now()->toDateString()))->toDateString();

        // 1) الإيرادات المحصّلة في الفترة
        $collected = Payment::whereBetween('paid_at', [$from, $to])->sum('amount');

        // 2) الدفع حسب الطريقة
        $byMethod = Payment::whereBetween('paid_at', [$from, $to])
            ->selectRaw('method, COUNT(*) as payments_count, SUM(amount) as total')
            ->groupBy('method')
            ->orderByDesc('total')
            ->get();

        // 3) الحجوزات حسب الحالة (اللي تبدأ في الفترة)
        $byStatus = Booking::whereBetween('start_date', [$from, $to])
            ->selectRaw('status, COUNT(*) as bookings_count, SUM(total_amount) as total')
            ->groupBy('status')
            ->get();

        // 4) أكثر 5 سيارات ربحًا
        $topCars = Booking::with('car')
            ->whereBetween('start_date', [$from, $to])
            ->where('status', '!=', BookingStatus::Cancelled->value)
            ->selectRaw('car_id, COUNT(*) as bookings_count, SUM(days) as days_count, SUM(total_amount) as revenue')
            ->groupBy('car_id')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        // مصاريف الصيانة لكل سيارة من الخمسة في نفس الفترة (باش نحسبوا الصافي)
        $carCosts = MaintenanceRecord::whereDate('performed_at', '>=', $from)->whereDate('performed_at', '<=', $to)
            ->whereIn('car_id', $topCars->pluck('car_id'))
            ->selectRaw('car_id, SUM(cost) as total')
            ->groupBy('car_id')
            ->pluck('total', 'car_id');
        foreach ($topCars as $row) {
            $row->setAttribute('maintenance_cost', (float) ($carCosts[$row->car_id] ?? 0));
        }

        // 5) مصاريف الصيانة في الفترة، والصافي (المحصّل - الصيانة)
        $maintenanceCost = (float) MaintenanceRecord::whereDate('performed_at', '>=', $from)->whereDate('performed_at', '<=', $to)->sum('cost');
        $net = (float) $collected - $maintenanceCost;

        // 6) المبالغ المستحقة على العملاء (كل الحجوزات غير الملغية)
        $outstanding = Booking::where('status', '!=', BookingStatus::Cancelled->value)
            ->withSum('payments', 'amount')
            ->get()
            ->sum(fn (Booking $booking) => $booking->remainingAmount());

        return view('reports.index', compact('from', 'to', 'collected', 'byMethod', 'byStatus', 'topCars', 'outstanding', 'maintenanceCost', 'net'));
    }
}
