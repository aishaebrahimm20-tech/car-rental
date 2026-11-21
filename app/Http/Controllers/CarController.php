<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
use App\Http\Requests\CarRequest;
use App\Models\Car;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Enums\BookingStatus;
use App\Models\Booking;

class CarController extends Controller
{
    // عرض قائمة السيارات مع البحث والتصفية
    public function index(Request $request)
    {
        $search = $request->query('search');
        $selectedStatus = $request->query('status');

        $cars = Car::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('plate_number', 'like', "%{$search}%");
                });
            })
            ->when($selectedStatus, fn($query, $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('cars.index', [
            'cars'           => $cars,
            'search'         => $search,
            'selectedStatus' => $selectedStatus,
            'statuses'       => CarStatus::cases(),
        ]);
    }

    // عرض نموذج إضافة سيارة
    public function create()
    {
        return view('cars.create', [
            'car'      => new Car(['status' => CarStatus::Available, 'mileage' => 0]),
            'statuses' => CarStatus::cases(),
        ]);
    }

    // حفظ السيارة الجديدة
    public function store(CarRequest $request)
    {
        Car::create($request->validated());

        return redirect()
            ->route('cars.index')
            ->with('success', 'تمت إضافة السيارة بنجاح.');
    }

    // عرض نموذج تعديل سيارة
    public function edit(Car $car)
    {
        return view('cars.edit', [
            'car'      => $car,
            'statuses' => CarStatus::cases(),
        ]);
    }

    // حفظ التعديلات
    public function update(CarRequest $request, Car $car)
    {
        $car->update($request->validated());

        return redirect()
            ->route('cars.index')
            ->with('success', 'تم تحديث بيانات السيارة بنجاح.');
    }

    // حذف السيارة (حذف ناعم: تختفي من القوائم لكن تبقى في قاعدة البيانات)
    public function destroy(Car $car)
    {
        Gate::authorize('admin'); // الحذف للمدير بس
        // ما نحذفوش سيارة عندها حجوزات مؤكدة أو جارية
        if (Booking::where('car_id', $car->id)->whereIn('status', BookingStatus::occupying())->exists()) {
            return back()->with('error', 'لا يمكن حذف سيارة لديها حجوزات مؤكدة أو جارية.');
        }
        $car->delete();

        return redirect()
            ->route('cars.index')
            ->with('success', 'تم حذف السيارة بنجاح.');
    }
}
