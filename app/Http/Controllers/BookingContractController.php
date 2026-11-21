<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Support\Facades\Storage;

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

        $booking->load(['customer', 'car', 'user', 'payments']);

        // شروط خاصة بالزبون (لو موجودة)، وإلا الشروط الافتراضية
        $terms = Storage::exists('contract-terms.txt')
            ? array_values(array_filter(array_map('trim', explode("\n", Storage::get('contract-terms.txt')))))
            : config('company.contract_terms');

        return view('bookings.contract', [
            'booking' => $booking,
            'terms' => $terms,
            'number' => str_pad((string) $booking->id, 6, '0', STR_PAD_LEFT),  // مثال: 000001
        ]);
    }
}
