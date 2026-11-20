<?php

namespace App\Enums;

// أدوار المستخدمين في المنظومة
enum UserRole: string
{
    case Admin = 'admin';
    case Employee = 'employee';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'مدير',
            self::Employee => 'موظف',
        };
    }
}
