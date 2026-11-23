<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    // المدير بس يقدر يضيف أو يعدّل مستخدمين
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        // المستخدم اللي قاعدين نعدلوا فيه (في الإضافة يكون فاضي)
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['required', 'boolean'],

            // كلمة المرور: إجبارية في الإضافة، واختيارية في التعديل
            // (سياسة موحّدة: 10 أحرف، كبير وصغير ورقم ورمز)
            'password' => [
                $user ? 'nullable' : 'required',
                'confirmed',
                ...PasswordPolicy::rules(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'حقل :attribute مطلوب.',
            'string' => 'حقل :attribute يجب أن يكون نصًا.',
            'max' => 'حقل :attribute يجب ألا يتجاوز :max حرفًا.',
            'email' => 'حقل :attribute يجب أن يكون بريدًا إلكترونيًا صحيحًا.',
            'unique' => ':attribute مسجّل مسبقًا لمستخدم آخر.',
            'enum' => 'قيمة :attribute غير صحيحة.',
            'boolean' => 'قيمة :attribute غير صحيحة.',
            ...PasswordPolicy::messages(),
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'الاسم',
            'email' => 'البريد الإلكتروني',
            'role' => 'الدور',
            'is_active' => 'الحالة',
            'password' => 'كلمة المرور',
        ];
    }
}
