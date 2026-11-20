<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
use App\Http\Requests\CarRequest;
use App\Models\Car;
use Illuminate\Http\Request;

class CarController extends Controller
{
    // عرض قائمة السيارات مع البحث والتصفية
    public function index(Request $request)
    {
        $search = $request->query('search');
        $selectedStatus = $request->query('status');

        $cars = Car::query()
            // لو فيه بحث: دوّر في الماركة أو الموديل أو رقم اللوحة
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('plate_number', 'like', "%{$search}%");
                });
            })
            // لو اختار حالة: اعرض السيارات اللي بالحالة هذي بس
            ->when($selectedStatus, fn($query, $status) => $query->where('status', $status))
            ->latest('id')          // الأحدث أولًا
            ->paginate(10)          // 10 في كل صفحة
            ->withQueryString();    // يحافظ على البحث لما تنتقلي بين الصفحات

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
            // سيارة فاضية بقيم افتراضية (الحالة: متاحة، العداد: 0)
            'car'      => new Car(['status' => CarStatus::Available, 'mileage' => 0]),
            'statuses' => CarStatus::cases(),
        ]);
    }

    // حفظ السيارة الجديدة
    public function store(CarRequest $request)
    {
        // validated() = البيانات اللي نجحت في التحقق بس
        Car::create($request->validated());

        return redirect()
            ->route('cars.index')
            ->with('success', 'تمت إضافة السيارة بنجاح.');
    }
}
