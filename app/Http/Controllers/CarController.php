<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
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
}
