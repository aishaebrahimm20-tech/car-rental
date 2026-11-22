<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Support\ArabicNumber;

class PaymentReceiptController extends Controller
{
    // إيصال استلام دفعة (نسختين في ورقة A4: للعميل وللشركة)
    public function __invoke(Booking $booking, Payment $payment)
    {
        $booking->load(['customer', 'car']);
        $payment->load('user');

        // المدفوع لحد هذي الدفعة (مش لحد اليوم)، باش الإيصال القديم يطلع صحيح لو انطبع بعدين
        $paidToDate = (float) $booking->payments()
            ->where(function ($query) use ($payment) {
                $query->where('paid_at', '<', $payment->paid_at)
                    ->orWhere(fn ($q) => $q->where('paid_at', $payment->paid_at)->where('id', '<=', $payment->id));
            })
            ->sum('amount');

        return view('payments.receipt', [
            'booking' => $booking,
            'payment' => $payment,
            'number' => 'R-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
            'paidToDate' => $paidToDate,
            'remaining' => max(0, (float) $booking->total_amount - $paidToDate),
            'amountWords' => ArabicNumber::money((float) $payment->amount, (string) config('company.currency')),
        ]);
    }
}
