<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, RecordsActivity;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    // حقول ما تطلعش أبدًا لو حولنا المستخدم لبيانات (حماية)
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',   // كلمة المرور تتشفّر تلقائيًا 🔒
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',   // كلمة مرور مؤقتة (ما تتعبّاش من النماذج، forceFill بس)
        ];
    }

    // ===== سجل العمليات =====
    public function activityLabel(): string
    {
        return "المستخدم {$this->name}";
    }

    public function activityFields(): array
    {
        return [
            'name' => 'الاسم',
            'email' => 'البريد',
            'role' => 'الدور',
            'is_active' => 'مفعّل',
            'password' => 'كلمة المرور',
        ];
    }

    // هل المستخدم مدير؟
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }
}
