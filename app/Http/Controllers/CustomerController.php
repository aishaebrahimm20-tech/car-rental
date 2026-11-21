<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;   // ← جديد (1)
use App\Enums\BookingStatus;
use App\Models\Booking;

class CustomerController extends Controller
{
    // قائمة العملاء مع البحث
    public function index(Request $request)
    {
        $search = $request->query('search');

        $customers = Customer::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('national_id', 'like', "%{$search}%")
                        ->orWhere('passport_number', 'like', "%{$search}%")
                        ->orWhere('driving_license_number', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'search'    => $search,
        ]);
    }

    // نموذج إضافة عميل
    public function create()
    {
        return view('customers.create', ['customer' => new Customer()]);
    }

    // حفظ العميل الجديد
    public function store(CustomerRequest $request)
    {
        Customer::create($request->validated());

        return redirect()
            ->route('customers.index')
            ->with('success', 'تمت إضافة العميل بنجاح.');
    }

    // نموذج تعديل عميل
    public function edit(Customer $customer)
    {
        return view('customers.edit', ['customer' => $customer]);
    }

    // حفظ التعديلات
    public function update(CustomerRequest $request, Customer $customer)
    {
        $customer->update($request->validated());

        return redirect()
            ->route('customers.index')
            ->with('success', 'تم تحديث بيانات العميل بنجاح.');
    }

    // حذف العميل (حذف ناعم)
    public function destroy(Customer $customer)
    {
        Gate::authorize('admin');   // ← جديد (2): الحذف للمدير بس

        // ما نحذفوش عميل عنده حجوزات مؤكدة أو جارية
        if (Booking::where('customer_id', $customer->id)->whereIn('status', BookingStatus::occupying())->exists()) {
            return back()->with('error', 'لا يمكن حذف عميل لديه حجوزات مؤكدة أو جارية.');
        }
        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('success', 'تم حذف العميل بنجاح.');
    }
}
