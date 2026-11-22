<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'full_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:100'],

            // لازم واحد منهم على الأقل: الرقم الوطني أو الجواز
            'national_id' => [
                'nullable',
                'required_without:passport_number',
                'digits:12',
                // الخانة الأولى: 1 للذكر أو 2 للأنثى
                'regex:/^[12]/',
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
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()],

            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * فحص ذكي خاص بليبيا 🇱🇾
     * تركيبة الرقم الوطني (12 خانة): [الجنس 1 خانة][سنة الميلاد 4 خانات][7 خانات]
     * مثال: 1 1990 0123456 ← ذكر من مواليد 1990
     * فلو الموظف كتب تاريخ ميلاد، لازم سنته تطابق السنة اللي في الرقم الوطني.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // لو فيه خطأ أصلًا في الرقم أو التاريخ، ما نزيدوش رسائل
                if ($validator->errors()->hasAny(['national_id', 'date_of_birth'])) {
                    return;
                }

                $nationalId = $this->input('national_id');
                $birthDate = $this->input('date_of_birth');

                if (! $nationalId || ! $birthDate) {
                    return;
                }

                $yearInId = (int) substr($nationalId, 1, 4);
                $birthYear = Carbon::parse($birthDate)->year;

                if ($yearInId !== $birthYear) {
                    $validator->errors()->add(
                        'date_of_birth',
                        "سنة الميلاد ({$birthYear}) لا تطابق السنة في الرقم الوطني ({$yearInId}). راجع الرقم أو التاريخ."
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'حقل :attribute مطلوب.',
            'string' => 'حقل :attribute يجب أن يكون نصًا.',
            'max' => 'حقل :attribute يجب ألا يتجاوز :max حرفًا.',
            'email' => 'حقل :attribute يجب أن يكون بريدًا إلكترونيًا صحيحًا.',
            'digits' => 'حقل :attribute يجب أن يتكون من :digits رقمًا.',
            'regex' => 'صيغة :attribute غير صحيحة.',
            'date' => 'حقل :attribute يجب أن يكون تاريخًا صحيحًا.',
            'unique' => ':attribute مسجّل مسبقًا لعميل آخر.',

            'national_id.required_without' => 'يجب إدخال الرقم الوطني أو رقم جواز السفر.',
            'passport_number.required_without' => 'يجب إدخال الرقم الوطني أو رقم جواز السفر.',
            'date_of_birth.before_or_equal' => 'يجب ألا يقل عمر العميل عن 18 سنة.',
            'national_id.regex' => 'الرقم الوطني يجب أن يبدأ بـ 1 (ذكر) أو 2 (أنثى).',
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'الاسم الكامل',
            'phone' => 'رقم الهاتف',
            'email' => 'البريد الإلكتروني',
            'national_id' => 'الرقم الوطني',
            'passport_number' => 'رقم جواز السفر',
            'driving_license_number' => 'رقم رخصة القيادة',
            'driving_license_expiry' => 'تاريخ انتهاء الرخصة',
            'date_of_birth' => 'تاريخ الميلاد',
            'address' => 'العنوان',
            'notes' => 'الملاحظات',
        ];
    }
}
