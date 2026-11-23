<?php

namespace App\Support;

use Closure;

// سياسة كلمات المرور الموحّدة لكل المنظومة (إضافة مستخدم، تغيير كلمة المرور، إنشاء المدير)
final class PasswordPolicy
{
    public const MIN = 10;

    public const MESSAGE = 'كلمة المرور لازم تكون 10 أحرف على الأقل، وفيها حرف إنجليزي كبير وحرف صغير ورقم ورمز (مثل @ أو #).';

    // كلمات سر مشهورة أو تجريبية ممنوعة حتى لو طابقت الشروط
    private const BANNED = [
        'admin@12345', 'employee@12345', 'password@123', 'p@ssw0rd123', 'qwerty@1234',
        'admin@123456', 'libya@12345', 'tripoli@123', 'welcome@123', 'abc@123456',
    ];

    /** @return list<mixed> */
    public static function rules(): array
    {
        return [
            'string',
            'min:'.self::MIN,
            'max:100',
            'regex:/[a-z]/',          // حرف صغير
            'regex:/[A-Z]/',          // حرف كبير
            'regex:/[0-9]/',          // رقم
            'regex:/[^A-Za-z0-9]/',   // رمز
            function (string $attribute, mixed $value, Closure $fail) {
                if (in_array(mb_strtolower((string) $value), self::BANNED, true)) {
                    $fail('كلمة المرور هذي مشهورة وسهلة التخمين، اختار وحدة غيرها.');
                }
            },
        ];
    }

    /** @return array<string, string> */
    public static function messages(string $field = 'password'): array
    {
        return [
            "{$field}.min" => self::MESSAGE,
            "{$field}.regex" => self::MESSAGE,
            "{$field}.max" => 'كلمة المرور طويلة جدًا.',
            "{$field}.confirmed" => 'تأكيد كلمة المرور غير مطابق.',
        ];
    }

    // كلمات السر التجريبية (نستعملوها في فحص الأمان)
    /** @return list<string> */
    public static function defaults(): array
    {
        return ['Admin@12345', 'Employee@12345', 'password'];
    }
}
