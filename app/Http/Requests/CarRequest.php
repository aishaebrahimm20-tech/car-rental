<?php

namespace App\Http\Requests;

use App\Enums\CarStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// قواعد التحقق من بيانات السيارة (للإضافة والتعديل)
class CarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $car = $this->route('car');

        // لو السيارة مع عميل الآن: حالتها ما تتبدلش من هني (تتبدل عند الاستلام)
        // غير هكي: مسموح "متاحة" أو "صيانة" بس، و"مؤجرة" تتحدد من الحجوزات
        $statusRule = $car?->status === CarStatus::Rented
            ? Rule::in([CarStatus::Rented->value])
            : Rule::enum(CarStatus::class)->except([CarStatus::Rented]);

        return [
            'brand'        => ['required', 'string', 'max:50'],
            'model'        => ['required', 'string', 'max:50'],
            'year'         => ['required', 'integer', 'min:1990', 'max:' . (now()->year + 1)],
            'plate_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('cars', 'plate_number')->ignore($car),
            ],
            'color'        => ['nullable', 'string', 'max:30'],
            'daily_rate'   => ['required', 'numeric', 'min:1', 'max:100000'],
            'mileage'      => ['required', 'integer', 'min:0'],
            'status'       => ['required', $statusRule],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required'  => 'حقل :attribute مطلوب.',
            'string'    => 'حقل :attribute يجب أن يكون نصًا.',
            'integer'   => 'حقل :attribute يجب أن يكون رقمًا صحيحًا.',
            'numeric'   => 'حقل :attribute يجب أن يكون رقمًا.',
            'min'       => 'حقل :attribute يجب ألا يقل عن :min.',
            'max'       => 'حقل :attribute يجب ألا يتجاوز :max.',
            'unique'    => ':attribute مسجّل مسبقًا لسيارة أخرى.',
            'enum'      => 'قيمة :attribute غير صحيحة.',
            'status.in' => 'لا يمكن تغيير حالة سيارة مؤجرة حاليًا. استلمها أولًا من صفحة الحجز.',
        ];
    }

    public function attributes(): array
    {
        return [
            'brand'        => 'الماركة',
            'model'        => 'الموديل',
            'year'         => 'سنة الصنع',
            'plate_number' => 'رقم اللوحة',
            'color'        => 'اللون',
            'daily_rate'   => 'السعر اليومي',
            'mileage'      => 'عداد الكيلومترات',
            'status'       => 'الحالة',
            'notes'        => 'الملاحظات',
        ];
    }
}
