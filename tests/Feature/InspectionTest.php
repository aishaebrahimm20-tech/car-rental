<?php

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    $this->admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
    $this->employee = User::factory()->create(['role' => UserRole::Employee, 'is_active' => true]);
    $car = Car::factory()->create(['status' => CarStatus::Rented, 'daily_rate' => 100]);
    $customer = Customer::factory()->create(['driving_license_expiry' => today()->addYear()]);

    // حجز جاري (السيارة مع العميل)
    $this->booking = Booking::forceCreate([
        'customer_id' => $customer->id,
        'car_id' => $car->id,
        'user_id' => $this->admin->id,
        'start_date' => today()->toDateString(),
        'end_date' => today()->addDays(3)->toDateString(),
        'days' => 3,
        'daily_rate' => 100,
        'total_amount' => 300,
        'status' => BookingStatus::Active,
        'pickup_mileage' => 1000,
        'picked_up_at' => now(),
    ]);
});

// صورة وهمية للاختبار (من غير ما نحتاجوا مكتبة GD)
function fakePhoto(string $name = 'photo.jpg'): UploadedFile
{
    return UploadedFile::fake()->create($name, 150, 'image/jpeg');
}

function inspectionData(array $overrides = []): array
{
    return array_merge([
        'fuel_level' => 4,
        'checklist' => ['tires', 'spare_tire', 'tools', 'lights', 'ac', 'glass', 'interior', 'documents'],
        'notes' => 'خدش صغير في الباب الأيمن',
        'photos' => [
            'front' => fakePhoto('front.jpg'),
            'back' => fakePhoto('back.jpg'),
            'right' => fakePhoto('right.jpg'),
            'left' => fakePhoto('left.jpg'),
        ],
        'extras' => [fakePhoto('scratch.jpg')],
    ], $overrides);
}

it('يحفظ فحص التسليم مع الصور في مجلد خاص', function () {
    $this->actingAs($this->employee)
        ->post(route('inspections.store', [$this->booking, 'pickup']), inspectionData())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('bookings.show', $this->booking));

    $inspection = Inspection::first();

    expect($inspection->photos)->toHaveCount(5)
        ->and($inspection->fuel_level)->toBe(4)
        ->and($inspection->problems())->toBe([])
        ->and($inspection->user_id)->toBe($this->employee->id);

    foreach ($inspection->photos as $photo) {
        Storage::disk('local')->assertExists($photo->path);
    }
});

it('يسجّل البنود اللي فيها مشكلة', function () {
    $this->actingAs($this->employee)
        ->post(route('inspections.store', [$this->booking, 'pickup']), inspectionData(['checklist' => ['tires', 'lights']]));

    expect(Inspection::first()->problems())->toContain('المكيّف', 'الإطار الاحتياطي')
        ->not->toContain('الإطارات');
});

it('يرفض الفحص من غير صور الجهات الأربع', function () {
    $data = inspectionData();
    unset($data['photos']['front']);

    $this->actingAs($this->employee)
        ->post(route('inspections.store', [$this->booking, 'pickup']), $data)
        ->assertSessionHasErrors('photos.front');

    expect(Inspection::count())->toBe(0);
});

it('يرفض ملف مش صورة', function () {
    $this->actingAs($this->employee)
        ->post(route('inspections.store', [$this->booking, 'pickup']), inspectionData([
            'extras' => [UploadedFile::fake()->create('virus.php', 10, 'application/x-php')],
        ]))
        ->assertSessionHasErrors('extras.0');
});

it('ما يسمحش بتسجيل نفس الفحص مرتين', function () {
    $this->actingAs($this->employee)->post(route('inspections.store', [$this->booking, 'pickup']), inspectionData());
    $this->actingAs($this->employee)->post(route('inspections.store', [$this->booking, 'pickup']), inspectionData());

    expect(Inspection::count())->toBe(1)
        ->and(InspectionPhoto::count())->toBe(5);
});

it('ما يسمحش بفحص الإرجاع قبل تسليم السيارة', function () {
    $this->booking->update(['status' => BookingStatus::Confirmed]);

    $this->actingAs($this->employee)
        ->post(route('inspections.store', [$this->booking, 'return']), inspectionData());

    expect(Inspection::count())->toBe(0);
});

it('يعرض صفحة الفحص والتقرير والصور للموظف بس', function () {
    $this->actingAs($this->employee)->post(route('inspections.store', [$this->booking, 'pickup']), inspectionData());
    $photo = InspectionPhoto::first();

    $this->actingAs($this->employee)->get(route('inspections.create', [$this->booking, 'return']))->assertOk();
    $this->actingAs($this->employee)->get(route('inspections.index', $this->booking))->assertOk()->assertSee('تقرير فحص السيارة');
    $this->actingAs($this->employee)->get(route('bookings.show', $this->booking))->assertOk()->assertSee('فحص التسليم');
    $this->actingAs($this->employee)->get($photo->url())->assertOk();

    // زائر من غير تسجيل دخول ما يشوفش الصور
    auth()->logout();
    $this->get($photo->url())->assertRedirect('/login');
});

it('المدير بس يحذف الفحص، والصور تنمسح معاه', function () {
    $this->actingAs($this->employee)->post(route('inspections.store', [$this->booking, 'pickup']), inspectionData());
    $inspection = Inspection::first();
    $paths = $inspection->photos->pluck('path');

    $this->actingAs($this->employee)
        ->delete(route('inspections.destroy', [$this->booking, $inspection]))
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->delete(route('inspections.destroy', [$this->booking, $inspection]))
        ->assertRedirect(route('bookings.show', $this->booking));

    expect(Inspection::count())->toBe(0)->and(InspectionPhoto::count())->toBe(0);
    foreach ($paths as $path) {
        Storage::disk('local')->assertMissing($path);
    }
});
