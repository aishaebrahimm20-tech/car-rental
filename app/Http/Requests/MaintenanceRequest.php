<?php

namespace App\Http\Requests;

use App\Enums\MaintenanceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(MaintenanceType::class)],
            'description' => ['required', 'string', 'max:255'],
            'cost' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'mileage' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'performed_at' => ['required', 'date', 'before_or_equal:today'],
            'garage' => ['nullable', 'string', 'max:100'],
            'next_due_date' => ['nullable', 'date', 'after:performed_at'],
            'next_due_mileage' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'in_workshop' => ['nullable', 'boolean'],
        ];
    }

    // الموعد الجاي بالعداد لازم يكون بعد عداد الصيانة (لو الاثنين مكتوبين)
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $mileage = $this->input('mileage');
                $next = $this->input('next_due_mileage');
                if (is_numeric($mileage) && is_numeric($next) && (int) $next <= (int) $mileage) {
                    $validator->errors()->add('next_due_mileage', 'عداد الموعد الجاي لازم يكون أكبر من عداد الصيانة.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'اختر نوع الصيانة.',
            'description.required' => 'اكتب شن تدار في الصيانة.',
            'cost.required' => 'التكلفة مطلوبة (0 لو مجانية).',
            'cost.numeric' => 'التكلفة يجب أن تكون رقمًا.',
            'performed_at.required' => 'تاريخ الصيانة مطلوب.',
            'performed_at.before_or_equal' => 'تاريخ الصيانة لا يمكن أن يكون في المستقبل.',
            'next_due_date.after' => 'الموعد الجاي لازم يكون بعد تاريخ الصيانة.',
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'نوع الصيانة',
            'description' => 'الوصف',
            'cost' => 'التكلفة',
            'mileage' => 'العداد',
            'performed_at' => 'تاريخ الصيانة',
            'garage' => 'الورشة',
            'next_due_date' => 'تاريخ الموعد الجاي',
            'next_due_mileage' => 'عداد الموعد الجاي',
            'notes' => 'الملاحظات',
        ];
    }
}
