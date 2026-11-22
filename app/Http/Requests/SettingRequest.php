<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// التحقق من بيانات صفحة الإعدادات (للمدير فقط)
class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', 'string', 'max:10'],
            'contract_terms' => ['nullable', 'string', 'max:5000'],
            // الشعار: صورة فقط، وحجمها أقل من 1 ميجا
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'حقل :attribute مطلوب.',
            'string' => 'حقل :attribute يجب أن يكون نصًا.',
            'max' => 'حقل :attribute طويل جدًا.',
            'logo.image' => 'الشعار يجب أن يكون صورة.',
            'logo.mimes' => 'الشعار يجب أن يكون بصيغة PNG أو JPG أو WEBP.',
            'logo.max' => 'حجم الشعار يجب ألا يتجاوز 1 ميجابايت.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'اسم الشركة',
            'phone' => 'الهاتف',
            'address' => 'العنوان',
            'currency' => 'العملة',
            'contract_terms' => 'بنود العقد',
            'logo' => 'الشعار',
        ];
    }
}
