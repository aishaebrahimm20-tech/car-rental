<?php

namespace Database\Factories;

use App\Enums\CarStatus;
use App\Models\Car;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * بيانات تجريبية واقعية للسيارات (للـ Demo والاختبارات)
 *
 * @extends Factory<Car>
 */
class CarFactory extends Factory
{
    public function definition(): array
    {
        // الماركة => [الموديل => فئة السعر]
        $cars = [
            'تويوتا' => ['كورولا' => 'economy', 'كامري' => 'mid', 'لاندكروزر' => 'luxury', 'هايلكس' => 'mid'],
            'هيونداي' => ['إلنترا' => 'economy', 'سوناتا' => 'mid', 'توسان' => 'mid', 'أكسنت' => 'economy'],
            'كيا' => ['سيراتو' => 'economy', 'سبورتاج' => 'mid', 'بيكانتو' => 'economy'],
            'نيسان' => ['صني' => 'economy', 'باترول' => 'luxury', 'ألتيما' => 'mid'],
            'مرسيدس' => ['C200' => 'luxury', 'E300' => 'luxury'],
        ];

        // السعر اليومي حسب الفئة (اقتصادية / متوسطة / فاخرة)
        $rates = [
            'economy' => [80, 90, 100, 120],
            'mid' => [150, 180, 200, 250],
            'luxury' => [300, 350, 400, 500],
        ];

        $brand = fake()->randomElement(array_keys($cars));
        $model = fake()->randomElement(array_keys($cars[$brand]));
        $year = fake()->numberBetween(2016, (int) date('Y'));

        // العداد منطقي حسب عمر السيارة: من 10 إلى 25 ألف كم في السنة
        $age = max(0, (int) date('Y') - $year);
        $mileage = $age * fake()->numberBetween(10000, 25000) + fake()->numberBetween(500, 8000);

        return [
            'brand' => $brand,
            'model' => $model,
            'year' => $year,
            'plate_number' => fake()->unique()->numerify('#-######'),
            'color' => fake()->randomElement(['أبيض', 'أسود', 'فضي', 'رمادي', 'أحمر', 'أزرق']),
            'daily_rate' => fake()->randomElement($rates[$cars[$brand][$model]]),
            // "متاحة" مكررة 4 مرات، يعني 80% من السيارات تكون متاحة
            'status' => fake()->randomElement([
                CarStatus::Available,
                CarStatus::Available,
                CarStatus::Available,
                CarStatus::Available,
                CarStatus::Maintenance,
            ]),
            'mileage' => $mileage,
            'notes' => null,
        ];
    }
}
