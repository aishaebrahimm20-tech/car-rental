<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Http\Requests\BookingRequest;
use App\Models\ActivityLog;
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

        $bookings = Booking::with(['customer', 'car', 'user'])
            ->withSum('payments', 'amount')   // مجموع المدفوع لكل حجز (باستعلام واحد)
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('customer', fn ($c) => $c->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"))
                        ->orWhereHas('car', fn ($c) => $c->where('plate_number', 'like', "%{$search}%"));
                });
            })
            ->when($selectedStatus, fn ($query, $status) => $query->where('status', $status))
            // الأحدث حسب تاريخ الاستلام (وبعدين رقم الحجز)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('bookings.index', [
            'bookings' => $bookings,
            'search' => $search,
            'selectedStatus' => $selectedStatus,
            'statuses' => BookingStatus::cases(),
        ]);
    }

    // نموذج حجز جديد
    public function create()
    {
        return view('bookings.create', [
            'customers' => Customer::orderBy('full_name')->get(),
            'cars' => Car::where('status', '!=', CarStatus::Maintenance)
                ->orderBy('brand')->orderBy('model')->get(),
        ]);
    }

    // حفظ الحجز
    public function store(BookingRequest $request)
    {
        $data = $request->validated();

        $booking = DB::transaction(function () use ($data, $request) {
            $car = Car::lockForUpdate()->findOrFail($data['car_id']);

            $start = Carbon::parse($data['start_date']);
            $end = Carbon::parse($data['end_date']);

            if (Booking::overlapping($car->id, $start, $end)->exists()) {
                throw ValidationException::withMessages([
                    'car_id' => 'تم حجز هذه السيارة للتو من مستخدم آخر. اختر سيارة أو تواريخ أخرى.',
                ]);
            }

            $days = (int) $start->diffInDays($end);

            return Booking::create([
                'customer_id' => $data['customer_id'],
                'car_id' => $car->id,
                'user_id' => $request->user()->id,
                'start_date' => $start,
                'end_date' => $end,
                'days' => $days,
                'daily_rate' => $car->daily_rate,
                'total_amount' => $days * $car->daily_rate,
                'status' => BookingStatus::Confirmed,
                'notes' => $data['notes'] ?? null,
                'deposit_amount' => $data['deposit_amount'] ?? 0,
            ]);
        });

        // بعد الحفظ نمشوا لصفحة تفاصيل الحجز
        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'تم إنشاء الحجز رقم '.$booking->id.' بنجاح.');
    }

    // صفحة تفاصيل الحجز
    public function show(Booking $booking)
    {
        $booking->load([
            'customer', 'car', 'user', 'payments.user',
            'inspections' => fn ($query) => $query->withCount('photos'),
            'inspections.user',
            'activities' => fn ($query) => $query->limit(50),
            'activities.user',
        ]);

        return view('bookings.show', ['booking' => $booking]);
    }

    // تسليم السيارة للعميل (مؤكد ← جارٍ)
    public function pickUp(Request $request, Booking $booking)
    {
        if (! $booking->canBePickedUp()) {
            return back()->with('error', 'لا يمكن تسليم السيارة لهذا الحجز الآن.');
        }

        $request->validate([
            'pickup_mileage' => ['required', 'integer', 'min:'.$booking->car->mileage],
        ], [
            'pickup_mileage.required' => 'قراءة العداد عند التسليم مطلوبة.',
            'pickup_mileage.integer' => 'قراءة العداد يجب أن تكون رقمًا صحيحًا.',
            'pickup_mileage.min' => 'قراءة العداد لا يمكن أن تكون أقل من القراءة الحالية (:min كم).',
        ]);

        // تعديل حالة السيارة والعداد ما يتسجلش لوحده، نسجلوا العملية كاملة بوصف واحد تحت
        ActivityLog::muted(fn () => DB::transaction(function () use ($request, $booking) {
            $car = Car::lockForUpdate()->findOrFail($booking->car_id);

            // السيارة لازم تكون فاضية فعلًا
            if ($car->status === CarStatus::Rented) {
                throw ValidationException::withMessages([
                    'pickup_mileage' => 'السيارة ما زالت مع عميل آخر ولم تُرجع بعد.',
                ]);
            }
            if ($car->status === CarStatus::Maintenance) {
                throw ValidationException::withMessages([
                    'pickup_mileage' => 'السيارة في الصيانة حاليًا.',
                ]);
            }

            $mileage = $request->integer('pickup_mileage');

            $booking->update([
                'status' => BookingStatus::Active,
                'pickup_mileage' => $mileage,
                'picked_up_at' => now(),
            ]);

            $car->update([
                'status' => CarStatus::Rented,
                'mileage' => $mileage,
            ]);
        }));

        $booking->load(['car', 'customer']);
        ActivityLog::record('pickup',
            "سلّم السيارة {$booking->car->brand} {$booking->car->model} ({$booking->car->plate_number}) للعميل {$booking->customer->full_name}"
            ." — الحجز #{$booking->id}، العداد ".number_format((int) $booking->pickup_mileage).' كم',
            $booking);

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'تم تسليم السيارة للعميل.');
    }

    // استلام السيارة من العميل (جارٍ ← مكتمل)
    public function returnCar(Request $request, Booking $booking)
    {
        if (! $booking->isActive()) {
            return back()->with('error', 'هذا الحجز ليس جاريًا.');
        }

        $request->validate([
            'return_mileage' => ['required', 'integer', 'min:'.$booking->pickup_mileage],
        ], [
            'return_mileage.required' => 'قراءة العداد عند الاستلام مطلوبة.',
            'return_mileage.integer' => 'قراءة العداد يجب أن تكون رقمًا صحيحًا.',
            'return_mileage.min' => 'قراءة العداد لا يمكن أن تكون أقل من قراءة التسليم (:min كم).',
        ]);

        $lateDays = $booking->lateDays();

        ActivityLog::muted(fn () => DB::transaction(function () use ($request, $booking, $lateDays) {
            $car = Car::lockForUpdate()->findOrFail($booking->car_id);

            $mileage = $request->integer('return_mileage');
            $days = $booking->days + $lateDays;   // أيام التأخير تنحسب بنفس سعر اليوم

            $booking->update([
                'status' => BookingStatus::Completed,
                'return_mileage' => $mileage,
                'returned_at' => now(),
                'days' => $days,
                'total_amount' => $days * $booking->daily_rate,
            ]);

            $car->update([
                'status' => CarStatus::Available,
                'mileage' => $mileage,
            ]);
        }));

        $booking->load(['car', 'customer']);
        $driven = (int) $booking->return_mileage - (int) $booking->pickup_mileage;
        ActivityLog::record('return',
            "استلم السيارة {$booking->car->brand} {$booking->car->model} ({$booking->car->plate_number}) من العميل {$booking->customer->full_name}"
            ." — الحجز #{$booking->id}، العداد ".number_format((int) $booking->return_mileage).' كم (قطعت '.number_format($driven).' كم)'
            .($lateDays > 0 ? "، تأخير {$lateDays} يوم" : ''),
            $booking);

        $message = 'تم استلام السيارة وإنهاء الحجز.';
        if ($lateDays > 0) {
            $message .= " تمت إضافة {$lateDays} يوم تأخير على المبلغ.";
        }

        return redirect()->route('bookings.show', $booking)->with('success', $message);
    }

    // تسوية التأمين: نرجّعوه للعميل كامل، أو نخصموا منه (أضرار، وقود، مخالفات...)
    public function settleDeposit(Request $request, Booking $booking)
    {
        if (! $booking->canSettleDeposit()) {
            return back()->with('error', 'لا يمكن تسوية التأمين لهذا الحجز.');
        }

        $data = $request->validate([
            'deposit_deducted' => ['required', 'numeric', 'min:0', 'max:'.$booking->deposit_amount],
            'deposit_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'deposit_deducted.required' => 'أدخل المبلغ المخصوم (0 لو التأمين يرجع كامل).',
            'deposit_deducted.numeric' => 'المبلغ المخصوم يجب أن يكون رقمًا.',
            'deposit_deducted.min' => 'المبلغ المخصوم لا يمكن أن يكون سالبًا.',
            'deposit_deducted.max' => 'المبلغ المخصوم لا يمكن أن يتجاوز مبلغ التأمين (:max).',
            'deposit_notes.max' => 'سبب الخصم طويل جدًا.',
        ]);

        // لو فيه خصم لازم سبب
        if ((float) $data['deposit_deducted'] > 0 && blank($data['deposit_notes'] ?? null)) {
            return back()->withInput()->withErrors(['deposit_notes' => 'اكتب سبب الخصم (مثلًا: خدش في الباب، وقود ناقص).']);
        }

        $booking->update([
            'deposit_deducted' => $data['deposit_deducted'],
            'deposit_notes' => $data['deposit_notes'] ?? null,
            'deposit_settled_at' => now(),
        ]);

        $currency = config('company.currency');
        ActivityLog::record('deposit',
            "سوّى تأمين الحجز #{$booking->id}: أُرجع ".number_format($booking->depositRefund(), 2)." {$currency}"
            .((float) $booking->deposit_deducted > 0
                ? '، خُصم '.number_format((float) $booking->deposit_deducted, 2)." {$currency} ({$booking->deposit_notes})"
                : ' كامل'),
            $booking);

        $message = 'تمت تسوية التأمين: يُرجع للعميل '.number_format($booking->depositRefund(), 2).' '.$currency;
        if ((float) $booking->deposit_deducted > 0) {
            $message .= '، وتم خصم '.number_format((float) $booking->deposit_deducted, 2).' '.$currency;
        }

        return redirect()->route('bookings.show', $booking)->with('success', $message.'.');
    }

    // إلغاء الحجز (مسموح قبل التسليم بس، ومن غير دفعات)
    public function cancel(Booking $booking)
    {
        if (! $booking->isConfirmed()) {
            return back()->with('error', 'يمكن إلغاء الحجوزات المؤكدة فقط، قبل تسليم السيارة.');
        }

        // ما نلغوش حجز عليه دفعات (لازم ترجع الفلوس للعميل أولًا)
        if ($booking->paidAmount() > 0) {
            return back()->with('error', 'لا يمكن إلغاء حجز عليه دفعات. يجب حذف الدفعات أولًا (إرجاع المبلغ للعميل).');
        }

        $booking->update([
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        ActivityLog::record('cancelled', "ألغى الحجز #{$booking->id} ({$booking->customer->full_name})", $booking);

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'تم إلغاء الحجز.');
    }
}
