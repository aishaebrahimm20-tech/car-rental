<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // حساب المدير (updateOrCreate: لو موجود يحدّثه، لو مش موجود ينشئه)
        User::updateOrCreate(
            ['email' => 'admin@carrental.ly'],
            [
                'name'      => 'مدير النظام',
                'password'  => 'Admin@12345',
                'role'      => UserRole::Admin,
                'is_active' => true,
            ]
        );

        // حساب موظف للتجربة
        User::updateOrCreate(
            ['email' => 'employee@carrental.ly'],
            [
                'name'      => 'موظف الاستقبال',
                'password'  => 'Employee@12345',
                'role'      => UserRole::Employee,
                'is_active' => true,
            ]
        );
    }
}
