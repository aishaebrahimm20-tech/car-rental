<?php

namespace App\Http\Controllers;

use App\Models\Booking;

class BookingContractController extends Controller
{
    // عرض عقد التأجير للطباعة
    public function __invoke(Booking $booking)
    {
        if ($booking->isCancelled()) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', 'لا يمكن طباعة عقد لحجز ملغي.');
        }

        $booking->load(['customer', 'car', 'user', 'payments', 'inspections']);

        // بنود العقد: من صفحة الإعدادات، أو الافتراضية
        $terms = config('company.contract_terms');

        return view('bookings.contract', [
            'booking' => $booking,
            'terms' => $terms,
            'number' => str_pad((string) $booking->id, 6, '0', STR_PAD_LEFT),  // مثال: 000001
        ]);
    }
}
