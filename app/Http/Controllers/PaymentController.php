<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    // تسجيل دفعة جديدة لحجز
    public function store(Request $request, Booking $booking)
    {
        if ($booking->isCancelled()) {
            return back()->with('error', 'لا يمكن تسجيل دفعة لحجز ملغي.');
        }

        $remaining = $booking->remainingAmount();

        if ($remaining <= 0) {
            return back()->with('error', 'هذا الحجز مدفوع بالكامل.');
        }

        $data = $request->validate([
            'amount'  => ['required', 'numeric', 'min:0.01', 'max:' . $remaining],
            'method'  => ['required', Rule::enum(PaymentMethod::class)],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'notes'   => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required'        => 'المبلغ مطلوب.',
            'amount.numeric'         => 'المبلغ يجب أن يكون رقمًا.',
            'amount.min'             => 'المبلغ يجب أن يكون أكبر من صفر.',
            'amount.max'             => 'المبلغ أكبر من المتبقي (:max).',
            'method.required'        => 'طريقة الدفع مطلوبة.',
            'method.enum'            => 'طريقة الدفع غير صحيحة.',
            'paid_at.required'       => 'تاريخ الدفع مطلوب.',
            'paid_at.date'           => 'تاريخ الدفع غير صحيح.',
            'paid_at.before_or_equal' => 'تاريخ الدفع لا يمكن أن يكون في المستقبل.',
            'notes.max'              => 'الملاحظات يجب ألا تتجاوز 500 حرف.',
        ]);

        $booking->payments()->create([
            ...$data,
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'تم تسجيل الدفعة بنجاح.');
    }

    // حذف دفعة (لتصحيح خطأ) - للمدير بس
    public function destroy(Booking $booking, Payment $payment)
    {
        Gate::authorize('admin');

        $payment->delete();

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'تم حذف الدفعة.');
    }
}
