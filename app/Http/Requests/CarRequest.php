<?php

namespace App\Http\Requests;

use App\Enums\CarStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// قواعد التحقق من بيانات السيارة (للإضافة والتعديل)
class CarRequest extends FormRequest
{
    // هل المستخدم مسموح له؟ (نربطوها بالصلاحيات لاحقًا)
    public function authorize(): bool
    {
        return true;
    }

    // القواعد
    public function rules(): array
    {
        return [
            'brand'        => ['required', 'string', 'max:50'],
            'model'        => ['required', 'string', 'max:50'],
            'year'         => ['required', 'integer', 'min:1990', 'max:' . (now()->year + 1)],
            'plate_number' => [
                'required',
                'string',
                'max:20',
                // رقم اللوحة ما يتكررش (وفي التعديل يتجاهل السيارة نفسها)
                Rule::unique('cars', 'plate_number')->ignore($this->route('car')),
            ],
            'color'        => ['nullable', 'string', 'max:30'],
            'daily_rate'   => ['required', 'numeric', 'min:1', 'max:100000'],
            'mileage'      => ['required', 'integer', 'min:0'],
            'status'       => ['required', Rule::enum(CarStatus::class)],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ];
    }

    // رسائل الأخطاء بالعربي
    public function messages(): array
    {
        return [
            'required' => 'حقل :attribute مطلوب.',
            'string'   => 'حقل :attribute يجب أن يكون نصًا.',
            'integer'  => 'حقل :attribute يجب أن يكون رقمًا صحيحًا.',
            'numeric'  => 'حقل :attribute يجب أن يكون رقمًا.',
            'min'      => 'حقل :attribute يجب ألا يقل عن :min.',
            'max'      => 'حقل :attribute يجب ألا يتجاوز :max.',
            'unique'   => ':attribute مسجّل مسبقًا لسيارة أخرى.',
            'enum'     => 'قيمة :attribute غير صحيحة.',
        ];
    }

    // أسماء الحقول بالعربي (تتحط مكان :attribute)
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
