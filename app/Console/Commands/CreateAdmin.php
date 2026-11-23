<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\PasswordPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

// إنشاء حساب مدير عند تركيب المنظومة عند زبون جديد
// الاستعمال: php artisan app:create-admin
class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'إنشاء حساب مدير جديد (يُستخدم عند التركيب)';

    public function handle(): int
    {
        $name = $this->ask('اسم المدير');
        $email = $this->ask('البريد الإلكتروني');
        $password = $this->secret('كلمة المرور (10 أحرف على الأقل: حرف كبير وصغير ورقم ورمز)');
        $confirm = $this->secret('أعد كتابة كلمة المرور');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'unique:users,email'],
                'password' => ['required', 'confirmed', ...PasswordPolicy::rules()],
            ],
            PasswordPolicy::messages()
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,   // تتشفّر تلقائيًا (hashed cast)
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->info("✔ تم إنشاء حساب المدير: {$email}");

        return self::SUCCESS;
    }
}
