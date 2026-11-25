<?php

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('يسمح للمدير بتعديل إعدادات الشركة', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'name' => 'شركة الاختبار',
            'phone' => '0911111111',
            'address' => 'طرابلس',
            'currency' => 'د.ل',
            'contract_terms' => "البند الأول\nالبند الثاني",
        ])
        ->assertRedirect(route('settings.edit'))
        ->assertSessionHasNoErrors();

    expect(Setting::where('key', 'name')->value('value'))->toBe('شركة الاختبار');
});

it('يمنع الموظف من صفحة الإعدادات', function () {
    $employee = User::factory()->create(['role' => UserRole::Employee, 'is_active' => true]);

    $this->actingAs($employee)->get(route('settings.edit'))->assertForbidden();
    $this->actingAs($employee)->put(route('settings.update'), ['name' => 'x', 'currency' => 'x'])->assertForbidden();
});

it('يقسم بنود العقد العربية بدون ما يكسر الحروف', function () {
    $terms = Setting::splitTerms("يلتزم المستأجر بإعادة السيارة في التاريخ المحدد.\r\n\nيمنع استخدام السيارة خارج ليبيا.");

    expect($terms)->toBe([
        'يلتزم المستأجر بإعادة السيارة في التاريخ المحدد.',
        'يمنع استخدام السيارة خارج ليبيا.',
    ]);
});
