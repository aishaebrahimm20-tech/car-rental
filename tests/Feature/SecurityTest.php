<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true, 'password' => 'Strong#Pass2026']);
});

function newUserData(string $password): array
{
    return [
        'name' => 'موظف جديد',
        'email' => 'new@office.ly',
        'role' => UserRole::Employee->value,
        'is_active' => 1,
        'password' => $password,
        'password_confirmation' => $password,
    ];
}

it('يرفض كلمات السر الضعيفة والمشهورة', function (string $password) {
    $this->actingAs($this->admin)
        ->post(route('users.store'), newUserData($password))
        ->assertSessionHasErrors('password');

    expect(User::where('email', 'new@office.ly')->exists())->toBeFalse();
})->with(['short1A#', 'alllowercase1#', 'NoNumbers##xx', 'NoSymbols1234', 'Admin@12345']);

it('الموظف الجديد لازم يغيّر كلمة المرور المؤقتة أول دخول', function () {
    $this->actingAs($this->admin)->post(route('users.store'), newUserData('Temp#Pass2026'))->assertSessionHasNoErrors();
    $employee = User::where('email', 'new@office.ly')->first();

    expect($employee->must_change_password)->toBeTrue();

    // أي صفحة ← تحويل لتغيير كلمة المرور
    $this->actingAs($employee)->get(route('dashboard'))->assertRedirect(route('password.edit'));
    $this->actingAs($employee)->get(route('password.edit'))->assertOk();

    $this->actingAs($employee)->put(route('password.update'), [
        'current_password' => 'Temp#Pass2026',
        'password' => 'My#OwnPass2026',
        'password_confirmation' => 'My#OwnPass2026',
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

    $employee->refresh();
    expect($employee->must_change_password)->toBeFalse()
        ->and(Hash::check('My#OwnPass2026', $employee->password))->toBeTrue();

    $this->actingAs($employee)->get(route('dashboard'))->assertOk();
});

it('تغيير كلمة المرور يطلب الحالية الصحيحة ومختلفة عنها', function () {
    $this->actingAs($this->admin)->put(route('password.update'), [
        'current_password' => 'wrong',
        'password' => 'Another#Pass2026',
        'password_confirmation' => 'Another#Pass2026',
    ])->assertSessionHasErrors('current_password');

    $this->actingAs($this->admin)->put(route('password.update'), [
        'current_password' => 'Strong#Pass2026',
        'password' => 'Strong#Pass2026',
        'password_confirmation' => 'Strong#Pass2026',
    ])->assertSessionHasErrors('password');
});

it('يقفل الحساب بعد 5 محاولات غلط حتى لو السادسة صحيحة', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'wrong-'.$i]);
    }

    $this->post('/login', ['email' => $this->admin->email, 'password' => 'Strong#Pass2026'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('الموظف الموقوف يطلع فورًا حتى لو كان داخل', function () {
    $employee = User::factory()->create(['role' => UserRole::Employee, 'is_active' => true]);
    $this->actingAs($employee)->get(route('dashboard'))->assertOk();

    $employee->update(['is_active' => false]);

    $this->actingAs($employee)->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('يرجّع رؤوس الأمان في كل صفحة', function () {
    $response = $this->get('/login');

    $response->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'same-origin');

    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");
});

it('فحص الأمان يكشف كلمات السر التجريبية', function () {
    User::factory()->create(['email' => 'admin@carrental.ly', 'password' => 'Admin@12345', 'is_active' => true]);

    $this->artisan('app:security-check')
        ->expectsOutputToContain('admin@carrental.ly')
        ->assertExitCode(1);
});

it('CSP صارمة: من غير unsafe-inline، والأكواد داخل الصفحة عندها nonce', function () {
    $response = $this->actingAs($this->admin)->get(route('maintenance.index'));

    $csp = $response->headers->get('Content-Security-Policy');
    preg_match("/'nonce-([^']+)'/", $csp, $match);

    expect($csp)->not->toContain('unsafe-inline')
        ->and($match[1] ?? null)->not->toBeNull();

    // ما فيش style="" ولا onclick داخل الصفحة
    $html = $response->getContent();
    expect($html)->not->toMatch('/\sstyle="/')
        ->not->toMatch('/\son(click|submit|change)="/');
});

it('ما يبعتش كوكي XSRF-TOKEN، وصفحات التحويل فاضية', function () {
    $response = $this->get('/login');
    expect(collect($response->headers->getCookies())->map->getName())->not->toContain('XSRF-TOKEN');

    $redirect = $this->get(route('dashboard'));
    $redirect->assertRedirect(route('login'));
    expect($redirect->getContent())->toBe('');
});
