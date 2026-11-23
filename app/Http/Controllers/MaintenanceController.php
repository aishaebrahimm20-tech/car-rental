<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
use App\Enums\MaintenanceType;
use App\Http\Requests\MaintenanceRequest;
use App\Models\ActivityLog;
use App\Models\Car;
use App\Models\MaintenanceRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MaintenanceController extends Controller
{
    // كل الصيانات (مع فلاتر ومجموع التكاليف والمواعيد القريبة)
    public function index(Request $request)
    {
        $filters = self::validateFilters($request);
        $query = self::filtered($filters);

        return view('maintenance.index', [
            'records' => (clone $query)->with(['car', 'user'])
                ->latest('performed_at')->latest('id')
                ->paginate(20)->withQueryString(),
            'totalCost' => (float) (clone $query)->sum('cost'),
            'byType' => (clone $query)->selectRaw('type, COUNT(*) as records_count, SUM(cost) as total')
                ->groupBy('type')->orderByDesc('total')->get(),
            'due' => MaintenanceRecord::dueSoon()->with('car')->orderBy('maintenance_records.next_due_date')->get(),
            'cars' => Car::orderBy('brand')->orderBy('model')->get(['id', 'brand', 'model', 'plate_number']),
            'types' => MaintenanceType::cases(),
            'filters' => $filters,
        ]);
    }

    // صفحة صيانة سيارة وحدة: السجل كامل + نموذج إضافة
    public function car(Car $car)
    {
        $records = $car->maintenanceRecords()->with('user')->get();

        return view('maintenance.car', [
            'car' => $car,
            'records' => $records,
            'totalCost' => (float) $records->sum('cost'),
            'yearCost' => (float) $records->filter(fn ($r) => $r->performed_at->year === now()->year)->sum('cost'),
            'due' => MaintenanceRecord::dueSoon()->where('maintenance_records.car_id', $car->id)->get(),
            'types' => MaintenanceType::cases(),
        ]);
    }

    public function store(MaintenanceRequest $request, Car $car)
    {
        $data = $request->validated();
        $inWorkshop = $request->boolean('in_workshop');

        if ($inWorkshop && $car->status === CarStatus::Rented) {
            return back()->withInput()->with('error', 'السيارة مع عميل حاليًا، ما تقدرش تحطها في الورشة.');
        }

        DB::transaction(function () use ($data, $car, $inWorkshop, $request) {
            $car->maintenanceRecords()->create([
                ...collect($data)->except('in_workshop')->all(),
                'user_id' => $request->user()->id,
            ]);

            // تحديث السيارة (العداد والحالة) من غير سطور زايدة في السجل
            ActivityLog::muted(function () use ($data, $car, $inWorkshop) {
                if (! empty($data['mileage']) && (int) $data['mileage'] > $car->mileage) {
                    $car->mileage = (int) $data['mileage'];
                }
                if ($inWorkshop) {
                    $car->status = CarStatus::Maintenance;
                }
                $car->save();
            });
        });

        $message = 'تم تسجيل الصيانة.';
        if ($inWorkshop) {
            $message .= ' السيارة الآن "في الصيانة" ولن تظهر للحجز حتى ترجعها.';
        }

        return redirect()->route('cars.maintenance', $car)->with('success', $message);
    }

    // السيارة رجعت من الورشة
    public function release(Car $car)
    {
        if ($car->status !== CarStatus::Maintenance) {
            return back()->with('error', 'السيارة مش في الصيانة.');
        }

        $car->update(['status' => CarStatus::Available]);   // يتسجّل تلقائيًا في سجل العمليات

        return back()->with('success', 'رجعت السيارة للخدمة وصارت متاحة للحجز.');
    }

    // حذف (للمدير بس)
    public function destroy(MaintenanceRecord $record)
    {
        $car = $record->car;
        $record->delete();

        return redirect()->route('cars.maintenance', $car)->with('success', 'تم حذف سجل الصيانة.');
    }

    // ===== مشتركة مع التصدير =====

    /** @return array<string, mixed> */
    public static function validateFilters(Request $request): array
    {
        return $request->validate([
            'car_id' => ['nullable', 'integer'],
            'type' => ['nullable', Rule::enum(MaintenanceType::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'to.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد تاريخ البداية.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<MaintenanceRecord>
     */
    public static function filtered(array $filters): Builder
    {
        return MaintenanceRecord::query()
            ->when($filters['car_id'] ?? null, fn ($q, $id) => $q->where('car_id', $id))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('performed_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('performed_at', '<=', $to));
    }
}
