<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Http\Requests\BookingRequest;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    // قائمة الحجوزات
    public function index(Request $request)
    {
        $search = $request->query('search');
        $selectedStatus = $request->query('status');

        $bookings = Booking::with(['customer', 'car', 'user'])   // نجيبوا البيانات المرتبطة مرة وحدة
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('customer', fn($c) => $c->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"))
                        ->orWhereHas('car', fn($c) => $c->where('plate_number', 'like', "%{$search}%"));
                });
            })
            ->when($selectedStatus, fn($query, $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('bookings.index', [
            'bookings'       => $bookings,
            'search'         => $search,
            'selectedStatus' => $selectedStatus,
            'statuses'       => BookingStatus::cases(),
        ]);
    }

    // نموذج حجز جديد
    public function create()
    {
        return view('bookings.create', [
            'customers' => Customer::orderBy('full_name')->get(),
            // السيارات اللي مش في الصيانة بس
            'cars'      => Car::where('status', '!=', CarStatus::Maintenance)
                ->orderBy('brand')->orderBy('model')->get(),
        ]);
    }

    // حفظ الحجز
    public function store(BookingRequest $request)
    {
        $data = $request->validated();

        // Transaction: يا يتنفذ كل شيء، يا ما يتنفذ شيء
        $booking = DB::transaction(function () use ($data, $request) {

            // نقفلوا السيارة مؤقتًا، باش ما يحجزهاش موظف ثاني في نفس اللحظة
            $car = Car::lockForUpdate()->findOrFail($data['car_id']);

            $start = Carbon::parse($data['start_date']);
            $end   = Carbon::parse($data['end_date']);

            // نتأكدوا مرة ثانية "داخل القفل"
            if (Booking::overlapping($car->id, $start, $end)->exists()) {
                throw ValidationException::withMessages([
                    'car_id' => 'تم حجز هذه السيارة للتو من مستخدم آخر. اختر سيارة أو تواريخ أخرى.',
                ]);
            }

            $days = (int) $start->diffInDays($end);

            return Booking::create([
                'customer_id'  => $data['customer_id'],
                'car_id'       => $car->id,
                'user_id'      => $request->user()->id,
                'start_date'   => $start,
                'end_date'     => $end,
                'days'         => $days,
                'daily_rate'   => $car->daily_rate,               // نحفظوا سعر اليوم "وقت الحجز"
                'total_amount' => $days * $car->daily_rate,
                'status'       => BookingStatus::Confirmed,
                'notes'        => $data['notes'] ?? null,
            ]);
        });

        return redirect()
            ->route('bookings.index')
            ->with('success', 'تم إنشاء الحجز رقم ' . $booking->id . ' بنجاح. المبلغ الإجمالي: '
                . number_format($booking->total_amount, 2) . ' ' . config('company.currency'));
    }
}
