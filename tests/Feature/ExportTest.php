<?php

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Car;
use App\Models\Customer;
use App\Models\User;
use App\Support\SpreadsheetExport;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
    $this->employee = User::factory()->create(['role' => UserRole::Employee, 'is_active' => true]);
    Car::factory()->count(3)->create();
    Customer::factory()->count(3)->create();
});

it('يصدّر كل الجداول لملف Excel للمدير', function (string $route) {
    $response = $this->actingAs($this->admin)->get(route($route));

    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('.xlsx');
})->with(['export.bookings', 'export.payments', 'export.customers', 'export.cars', 'export.maintenance', 'export.activity']);

it('الموظف ما يقدرش يصدّر', function () {
    $this->actingAs($this->employee)->get(route('export.customers'))->assertForbidden();
});

it('كل تصدير يتسجّل في سجل العمليات', function () {
    $this->actingAs($this->admin)->get(route('export.customers'));

    expect(ActivityLog::where('event', 'export')->first()->description)->toContain('العملاء');
});

it('يبني ملف xlsx سليم فيه العربي والأرقام', function () {
    $path = SpreadsheetExport::buildXlsx('تجربة', [['الاسم'], ['المبلغ', 'money']], [['أحمد <&>', 150.5], ['=SUM(A1)', 99]], [null, 249.5]);

    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    @unlink($path);

    expect($sheet)->toContain('rightToLeft="1"')
        ->toContain('أحمد &lt;&amp;&gt;')
        ->toContain('<v>150.5</v>')
        ->toContain('t="inlineStr"')          // النص اللي يبدا بـ = يتخزن كنص، مش معادلة
        ->not->toContain('<f>');
});
