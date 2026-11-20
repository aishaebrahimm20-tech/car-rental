<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// قواعد التحقق من بيانات العميل (للإضافة والتعديل)
class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // العميل اللي قاعدين نعدلوا فيه (في الإضافة يكون فاضي)
        $customer = $this->route('customer');

        return [
            'full_name'   => ['required', 'string', 'max:100'],
            'phone'       => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'email'       => ['nullable', 'email', 'max:100'],

            // لازم واحد منهم على الأقل: الرقم الوطني أو الجواز
            'national_id' => [
                'nullable',
                'required_without:passport_number',
                'digits:12',
                Rule::unique('customers', 'national_id')->ignore($customer),
            ],
            'passport_number' => [
                'nullable',
                'required_without:national_id',
                'string',
                'max:20',
                Rule::unique('customers', 'passport_number')->ignore($customer),
            ],

            'driving_license_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('customers', 'driving_license_number')->ignore($customer),
            ],
            'driving_license_expiry' => ['required', 'date'],

            // العميل لازم عمره 18 سنة أو أكثر
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:' . now()->subYears(18)->toDateString()],

            'address' => ['nullable', 'string', 'max:255'],
            'notes'   => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'حقل :attribute مطلوب.',
            'string'   => 'حقل :attribute يجب أن يكون نصًا.',
            'max'      => 'حقل :attribute يجب ألا يتجاوز :max حرفًا.',
            'email'    => 'حقل :attribute يجب أن يكون بريدًا إلكترونيًا صحيحًا.',
            'digits'   => 'حقل :attribute يجب أن يتكون من :digits رقمًا.',
            'regex'    => 'صيغة :attribute غير صحيحة.',
            'date'     => 'حقل :attribute يجب أن يكون تاريخًا صحيحًا.',
            'unique'   => ':attribute مسجّل مسبقًا لعميل آخر.',

            'national_id.required_without'     => 'يجب إدخال الرقم الوطني أو رقم جواز السفر.',
            'passport_number.required_without' => 'يجب إدخال الرقم الوطني أو رقم جواز السفر.',
            'date_of_birth.before_or_equal'    => 'يجب ألا يقل عمر العميل عن 18 سنة.',
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name'              => 'الاسم الكامل',
            'phone'                  => 'رقم الهاتف',
            'email'                  => 'البريد الإلكتروني',
            'national_id'            => 'الرقم الوطني',
            'passport_number'        => 'رقم جواز السفر',
            'driving_license_number' => 'رقم رخصة القيادة',
            'driving_license_expiry' => 'تاريخ انتهاء الرخصة',
            'date_of_birth'          => 'تاريخ الميلاد',
            'address'                => 'العنوان',
            'notes'                  => 'الملاحظات',
        ];
    }
}
