<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use App\Models\MaintenanceRecord;
use App\Models\Payment;
use App\Support\SpreadsheetExport;
use Illuminate\Http\Request;

// تصدير البيانات لـ Excel (للمدير بس، وكل تصدير يتسجّل في سجل العمليات)
// كل تصدير يحترم نفس الفلاتر المعروضة في الصفحة
class ExportController extends Controller
{
    public function bookings(Request $request)
    {
        $query = Booking::filter($request->query('search'), $request->query('status'))
            ->with(['customer', 'car', 'user'])
            ->withSum('payments', 'amount')
            ->orderByDesc('start_date')->orderByDesc('id');

        $sum = ['total' => 0.0, 'paid' => 0.0, 'remaining' => 0.0];
        $rows = (function () use ($query, &$sum) {
            foreach ($query->lazy(500) as $b) {
                $paid = (float) ($b->getAttribute('payments_sum_amount') ?? 0);
                $remaining = $b->isCancelled() ? 0 : max(0, (float) $b->total_amount - $paid);
                $sum['total'] += $b->isCancelled() ? 0 : (float) $b->total_amount;
                $sum['paid'] += $paid;
                $sum['remaining'] += $remaining;

                yield [
                    $b->id, $b->customer->full_name, $b->customer->phone,
                    $b->car->brand.' '.$b->car->model, $b->car->plate_number,
                    $b->start_date->format('Y-m-d'), $b->end_date->format('Y-m-d'), $b->days,
                    $b->daily_rate, $b->total_amount, $paid, $remaining,
                    $b->deposit_amount, $b->status->label(), $b->user->name,
                ];
            }
        })();

        return $this->send('bookings', 'الحجوزات', [
            ['رقم الحجز', 'int'], ['العميل'], ['الهاتف'], ['السيارة'], ['اللوحة'],
            ['الاستلام'], ['الإرجاع'], ['الأيام', 'int'], ['سعر اليوم', 'money'],
            ['الإجمالي', 'money'], ['المدفوع', 'money'], ['المتبقي', 'money'],
            ['التأمين', 'money'], ['الحالة'], ['بواسطة'],
        ], $rows, fn () => [null, 'المجموع (بدون الملغي)', null, null, null, null, null, null, null, $sum['total'], $sum['paid'], $sum['remaining']]);
    }

    public function payments(Request $request)
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->toDateString();

        $query = Payment::whereBetween('paid_at', [$from, $to])
            ->with(['booking.customer', 'booking.car', 'user'])
            ->orderBy('paid_at')->orderBy('id');

        $total = 0.0;
        $rows = (function () use ($query, &$total) {
            foreach ($query->lazy(500) as $p) {
                $total += (float) $p->amount;
                yield [
                    'R-'.str_pad((string) $p->id, 6, '0', STR_PAD_LEFT), $p->paid_at->format('Y-m-d'),
                    $p->booking_id, $p->booking->customer->full_name,
                    $p->booking->car->brand.' '.$p->booking->car->model.' ('.$p->booking->car->plate_number.')',
                    $p->amount, $p->method->label(), $p->user->name, $p->notes,
                ];
            }
        })();

        return $this->send('payments', "المدفوعات من {$from} إلى {$to}", [
            ['رقم الإيصال'], ['التاريخ'], ['الحجز', 'int'], ['العميل'], ['السيارة'],
            ['المبلغ', 'money'], ['الطريقة'], ['استلمها'], ['ملاحظات'],
        ], $rows, fn () => [null, null, null, null, 'المجموع', $total]);
    }

    public function customers(Request $request)
    {
        $query = Customer::search($request->query('search'))->withCount('bookings')->orderBy('full_name');

        $rows = (function () use ($query) {
            foreach ($query->lazy(500) as $c) {
                yield [
                    $c->full_name, $c->phone, $c->email, $c->national_id, $c->passport_number,
                    $c->driving_license_number, $c->driving_license_expiry?->format('Y-m-d'),
                    $c->date_of_birth?->format('Y-m-d'), $c->address, (int) $c->getAttribute('bookings_count'),
                ];
            }
        })();

        return $this->send('customers', 'العملاء', [
            ['الاسم'], ['الهاتف'], ['البريد'], ['الرقم الوطني'], ['الجواز'],
            ['رقم الرخصة'], ['انتهاء الرخصة'], ['تاريخ الميلاد'], ['العنوان'], ['عدد الحجوزات', 'int'],
        ], $rows);
    }

    public function cars(Request $request)
    {
        $query = Car::filter($request->query('search'), $request->query('status'))
            ->withSum('maintenanceRecords', 'cost')
            ->withCount(['bookings' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->orderBy('brand')->orderBy('model');

        $rows = (function () use ($query) {
            foreach ($query->lazy(500) as $car) {
                yield [
                    $car->brand, $car->model, $car->year, $car->plate_number, $car->color,
                    $car->daily_rate, $car->mileage, $car->status->label(),
                    (int) $car->getAttribute('bookings_count'), (float) ($car->getAttribute('maintenance_records_sum_cost') ?? 0),
                ];
            }
        })();

        return $this->send('cars', 'السيارات', [
            ['الماركة'], ['الموديل'], ['السنة', 'int'], ['اللوحة'], ['اللون'],
            ['سعر اليوم', 'money'], ['العداد', 'int'], ['الحالة'], ['عدد الحجوزات', 'int'], ['تكاليف الصيانة', 'money'],
        ], $rows);
    }

    public function maintenance(Request $request)
    {
        $query = MaintenanceController::filtered(MaintenanceController::validateFilters($request))
            ->with(['car', 'user'])
            ->orderBy('performed_at')->orderBy('id');

        $total = 0.0;
        $rows = (function () use ($query, &$total) {
            foreach ($query->lazy(500) as $m) {
                $total += (float) $m->cost;
                yield [
                    $m->performed_at->format('Y-m-d'), $m->car->brand.' '.$m->car->model, $m->car->plate_number,
                    $m->type->label(), $m->description, $m->mileage, $m->garage, $m->cost,
                    $m->nextDueLabel(), $m->user->name, $m->notes,
                ];
            }
        })();

        return $this->send('maintenance', 'سجل الصيانة', [
            ['التاريخ'], ['السيارة'], ['اللوحة'], ['النوع'], ['الوصف'], ['العداد', 'int'],
            ['الورشة'], ['التكلفة', 'money'], ['الموعد الجاي'], ['سجّلها'], ['ملاحظات'],
        ], $rows, fn () => [null, null, null, null, null, null, 'المجموع', $total]);
    }

    public function activity(Request $request)
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'event' => ['nullable', 'string'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $query = ActivityLog::filter($filters)->with('user')->latest('id');

        $rows = (function () use ($query) {
            foreach ($query->lazy(500) as $log) {
                $changes = collect($log->changes ?? [])
                    ->map(fn ($c, $field) => $field.': '.($c['old'] ?? '—').' ← '.($c['new'] ?? '—'))
                    ->implode(' | ');
                yield [
                    $log->created_at->format('Y-m-d H:i'), $log->user?->name ?? 'زائر',
                    $log->eventLabel(), $log->description, $changes, $log->ip_address,
                ];
            }
        })();

        return $this->send('activity-log', 'سجل العمليات', [
            ['الوقت'], ['المستخدم'], ['العملية'], ['التفاصيل'], ['التعديلات'], ['IP'],
        ], $rows);
    }

    private function send(string $file, string $title, array $columns, iterable $rows, ?\Closure $totals = null)
    {
        ActivityLog::record('export', "صدّر ملف Excel: {$title}");

        return SpreadsheetExport::download($file, $title, $columns, $rows, $totals);
    }
}
