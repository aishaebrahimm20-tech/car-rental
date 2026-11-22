<?php

namespace App\Http\Requests;

use App\Enums\CarStatus;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // القواعد الأساسية
    public function rules(): array
    {
        return [
            'customer_id' => ['required', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'car_id' => ['required', Rule::exists('cars', 'id')->whereNull('deleted_at')],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            // التأمين اختياري (0 = بدون تأمين)
            'deposit_amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ];
    }

    // الحمايات الذكية (تتنفذ بعد ما تنجح القواعد الأساسية)
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // لو فيه أخطاء أساسية، ما نكملوش
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $customer = Customer::find($this->customer_id);
                $car = Car::find($this->car_id);
                $start = Carbon::parse($this->start_date);
                $end = Carbon::parse($this->end_date);

                // 1) رخصة العميل لازم تبقى صالحة لآخر يوم في الحجز
                if ($customer->driving_license_expiry->lt($end)) {
                    $validator->errors()->add(
                        'customer_id',
                        'رخصة قيادة العميل تنتهي بتاريخ '.$customer->driving_license_expiry->format('Y-m-d').'، أي قبل نهاية الحجز.'
                    );
                }

                // 2) السيارة ما تكونش في الصيانة
                if ($car->status === CarStatus::Maintenance) {
                    $validator->errors()->add('car_id', 'هذه السيارة في الصيانة حاليًا ولا يمكن حجزها.');
                }

                // 3) السيارة ما تكونش محجوزة في نفس الفترة
                if (Booking::overlapping($car->id, $start, $end)->exists()) {
                    $validator->errors()->add('car_id', 'السيارة محجوزة في جزء من هذه الفترة. اختر تواريخ أو سيارة أخرى.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'حقل :attribute مطلوب.',
            'exists' => ':attribute غير موجود.',
            'date' => 'حقل :attribute يجب أن يكون تاريخًا صحيحًا.',
            'max' => 'حقل :attribute يجب ألا يتجاوز :max حرفًا.',
            'start_date.after_or_equal' => 'تاريخ الاستلام لا يمكن أن يكون في الماضي.',
            'end_date.after' => 'تاريخ الإرجاع يجب أن يكون بعد تاريخ الاستلام.',
            'deposit_amount.numeric' => 'مبلغ التأمين يجب أن يكون رقمًا.',
            'deposit_amount.min' => 'مبلغ التأمين لا يمكن أن يكون سالبًا.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id' => 'العميل',
            'car_id' => 'السيارة',
            'start_date' => 'تاريخ الاستلام',
            'end_date' => 'تاريخ الإرجاع',
            'notes' => 'الملاحظات',
            'deposit_amount' => 'مبلغ التأمين',
        ];
    }
}
