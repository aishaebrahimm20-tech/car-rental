<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\MaintenanceType;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use App\Models\MaintenanceRecord;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * بيانات عرض (Demo) واقعية: حجوزات آخر شهرين، مدفوعات، سيارات مؤجرة، ومتأخر واحد.
 * ⚠️ للتجربة والعرض فقط، لا تُشغَّل عند زبون حقيقي أبدًا.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // إعدادات شركة تجريبية + شعارها (الصورة محفوظة في database/seeders/assets)
        Storage::disk('public')->put(
            'logos/demo-logo.png',
            file_get_contents(database_path('seeders/assets/demo-logo.png'))
        );

        Setting::put([
            'name' => 'شركة الأمان لتأجير السيارات',
            'phone' => '0912345678',
            'address' => 'طرابلس - شارع عمر المختار، بجانب ميدان الشهداء',
            'currency' => 'د.ل',
            'logo' => 'logos/demo-logo.png',
        ]);

        // موظفة إضافية
        User::updateOrCreate(
            ['email' => 'sara@carrental.ly'],
            ['name' => 'سارة الورفلي', 'password' => 'Employee@12345', 'role' => UserRole::Employee, 'is_active' => true]
        );

        $users = User::pluck('id');
        $customers = Customer::pluck('id');
        $today = today();

        foreach (Car::where('status', CarStatus::Available)->get() as $car) {
            // نبدوا من قبل شهرين، والعداد أقل من الحالي شوية
            $cursor = $today->copy()->subDays(60);
            $mileage = max(0, $car->mileage - fake()->numberBetween(3000, 6000));
            $carStatus = CarStatus::Available;

            while (true) {
                $start = $cursor->copy()->addDays(fake()->numberBetween(0, 6));
                $days = fake()->numberBetween(1, 7);
                $end = $start->copy()->addDays($days);

                // حجز مستقبلي (مؤكد) لو قريب، وبعدها نوقفوا
                if ($start->gt($today)) {
                    if ($start->lte($today->copy()->addDays(10)) && fake()->boolean(60)) {
                        $booking = $this->booking($car, $customers->random(), $users->random(), $start, $end, $days, BookingStatus::Confirmed);
                        if (fake()->boolean(40)) {
                            $this->pay($booking, round($booking->total_amount / 2), $start->copy()->subDays(1));
                        }
                    }
                    break;
                }

                // حجز جاري (السيارة مع العميل توا)
                if ($end->gte($today)) {
                    $booking = $this->booking($car, $customers->random(), $users->random(), $start, $end, $days, BookingStatus::Active, [
                        'pickup_mileage' => $mileage,
                        'picked_up_at' => $start->copy()->setTime(10, 0),
                    ]);
                    $this->pay($booking, fake()->boolean(60) ? $booking->total_amount : round($booking->total_amount / 2), $start);
                    $carStatus = CarStatus::Rented;
                    break;
                }

                // 10% من الحجوزات القديمة ملغية
                if (fake()->boolean(10)) {
                    $this->booking($car, $customers->random(), $users->random(), $start, $end, $days, BookingStatus::Cancelled, [
                        'cancelled_at' => $start->copy()->subDay()->setTime(12, 0),
                    ]);
                    $cursor = $start->copy()->addDay();

                    continue;
                }

                // حجز مكتمل: تسلّم ورجع، والعداد زاد
                $driven = $days * fake()->numberBetween(80, 300);
                $booking = $this->booking($car, $customers->random(), $users->random(), $start, $end, $days, BookingStatus::Completed, [
                    'pickup_mileage' => $mileage,
                    'return_mileage' => $mileage + $driven,
                    'picked_up_at' => $start->copy()->setTime(10, 0),
                    'returned_at' => $end->copy()->setTime(11, 30),
                ]);
                $mileage += $driven;

                // 90% مدفوعة بالكامل (دفعة أو دفعتين)، و10% عليها باقي
                if (fake()->boolean(90)) {
                    $first = fake()->boolean(50) ? $booking->total_amount : round($booking->total_amount / 2);
                    $this->pay($booking, $first, $start);
                    if ($first < $booking->total_amount) {
                        $this->pay($booking, $booking->total_amount - $first, $end);
                    }
                } else {
                    $this->pay($booking, round($booking->total_amount / 3), $start);
                }

                $cursor = $end->copy();
            }

            $car->update(['mileage' => $mileage, 'status' => $carStatus]);
        }

        // حجز متأخر واحد (باش يبان تنبيه "سيارات متأخرة" في لوحة التحكم)
        $car = Car::where('status', CarStatus::Available)->inRandomOrder()->first();
        if ($car) {
            $start = $today->copy()->subDays(5);
            $end = $today->copy()->subDays(2);
            $booking = $this->booking($car, $customers->random(), $users->random(), $start, $end, 3, BookingStatus::Active, [
                'pickup_mileage' => $car->mileage,
                'picked_up_at' => $start->copy()->setTime(9, 0),
            ]);
            $this->pay($booking, $booking->total_amount, $start);
            $car->update(['status' => CarStatus::Rented]);
        }

        $this->seedMaintenance($users->all());
    }

    // سجل صيانة واقعي: تغيير زيت لكل سيارة + صيانات متفرقة، وكم سيارة موعد زيتها قرّب
    /** @param  list<int>  $users */
    private function seedMaintenance(array $users): void
    {
        $garages = ['ورشة الهضبة', 'مركز النجم للصيانة', 'ورشة سوق الجمعة', 'الوكيل المعتمد'];
        $extras = [
            [MaintenanceType::Tires, 'تبديل 4 إطارات', [900, 1600]],
            [MaintenanceType::Brakes, 'تبديل فحمات الفرامل الأمامية', [150, 300]],
            [MaintenanceType::Battery, 'بطارية جديدة 70 أمبير', [280, 420]],
            [MaintenanceType::Repair, 'إصلاح المكيّف وتعبئة غاز', [200, 450]],
            [MaintenanceType::Bodywork, 'معالجة خدش في الصدام الخلفي', [150, 350]],
        ];

        foreach (Car::all() as $index => $car) {
            // آخر تغيير زيت: قبل 500-4800 كم (كل رابع سيارة قرّب موعدها)
            $since = $index % 4 === 0 ? fake()->numberBetween(4600, 5200) : fake()->numberBetween(500, 4000);
            $oilMileage = max(0, (int) round(($car->mileage - $since) / 100) * 100);
            $oilDate = today()->subDays(fake()->numberBetween(10, 120));

            // تغيير الزيت اللي قبله (تاريخي)
            MaintenanceRecord::forceCreate([
                'car_id' => $car->id, 'user_id' => fake()->randomElement($users),
                'type' => MaintenanceType::OilChange, 'description' => 'زيت 5W-30 + فلتر زيت',
                'cost' => fake()->randomElement([120, 140, 160]), 'mileage' => max(0, $oilMileage - 5000),
                'performed_at' => $oilDate->copy()->subMonths(6), 'garage' => fake()->randomElement($garages),
                'next_due_mileage' => $oilMileage, 'next_due_date' => $oilDate,
            ]);

            // آخر تغيير زيت
            MaintenanceRecord::forceCreate([
                'car_id' => $car->id, 'user_id' => fake()->randomElement($users),
                'type' => MaintenanceType::OilChange, 'description' => 'زيت 5W-30 + فلتر زيت + فلتر هواء',
                'cost' => fake()->randomElement([150, 170, 190]), 'mileage' => $oilMileage,
                'performed_at' => $oilDate, 'garage' => fake()->randomElement($garages),
                'next_due_mileage' => $oilMileage + 5000, 'next_due_date' => $oilDate->copy()->addMonths(6),
            ]);

            // صيانة إضافية لبعض السيارات
            if (fake()->boolean(50)) {
                [$type, $description, [$min, $max]] = fake()->randomElement($extras);
                MaintenanceRecord::forceCreate([
                    'car_id' => $car->id, 'user_id' => fake()->randomElement($users),
                    'type' => $type, 'description' => $description,
                    'cost' => fake()->numberBetween($min, $max), 'mileage' => max(0, $car->mileage - fake()->numberBetween(100, 2000)),
                    'performed_at' => today()->subDays(fake()->numberBetween(3, 55)),
                    'garage' => fake()->randomElement($garages),
                ]);
            }
        }
    }

    private function booking(Car $car, int $customerId, int $userId, Carbon $start, Carbon $end, int $days, BookingStatus $status, array $extra = []): Booking
    {
        return Booking::forceCreate(array_merge($this->deposit($car, $end, $status), [
            'customer_id' => $customerId,
            'car_id' => $car->id,
            'user_id' => $userId,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days' => $days,
            'daily_rate' => $car->daily_rate,
            'total_amount' => $car->daily_rate * $days,
            'status' => $status,
            'created_at' => $start->copy()->subDays(fake()->numberBetween(1, 4))->setTime(13, 0),
            'updated_at' => $start->copy()->setTime(13, 0),
        ], $extra));
    }

    // التأمين حسب فئة السيارة؛ الحجوزات المكتملة تتسوّى (أغلبها يرجع كامل)
    private function deposit(Car $car, Carbon $end, BookingStatus $status): array
    {
        if ($status === BookingStatus::Cancelled) {
            return [];
        }

        $amount = match (true) {
            $car->daily_rate >= 300 => 1000,
            $car->daily_rate >= 150 => 500,
            default => 300,
        };
        $data = ['deposit_amount' => $amount];

        if ($status === BookingStatus::Completed) {
            $data['deposit_settled_at'] = $end->copy()->setTime(11, 45);
            if (fake()->boolean(15)) {
                $data['deposit_deducted'] = fake()->randomElement([50, 80, 100, 150]);
                $data['deposit_notes'] = fake()->randomElement([
                    'وقود ناقص عن مستوى الاستلام',
                    'خدش خفيف في الصدام الخلفي',
                    'تنظيف داخلي (أوساخ ورمل)',
                    'مخالفة مرورية خلال فترة الإيجار',
                ]);
            }
        }

        return $data;
    }

    private function pay(Booking $booking, float $amount, Carbon $date): void
    {
        if ($amount <= 0) {
            return;
        }

        Payment::forceCreate([
            'booking_id' => $booking->id,
            'user_id' => $booking->user_id,
            'amount' => $amount,
            'method' => fake()->randomElement([PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Card, PaymentMethod::Transfer]),
            // الدفع ما يكونش في المستقبل
            'paid_at' => $date->copy()->min(today())->toDateString(),
        ]);
    }
}
