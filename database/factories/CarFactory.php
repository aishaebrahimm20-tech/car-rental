<?php

namespace Database\Factories;

use App\Enums\CarStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Car>
 */
class CarFactory extends Factory
{
    public function definition(): array
    {
        // الماركات وموديلاتها (باش البيانات تبان حقيقية)
        $cars = [
            'تويوتا'  => ['كورولا', 'كامري', 'لاندكروزر', 'هايلكس'],
            'هيونداي' => ['إلنترا', 'سوناتا', 'توسان', 'أكسنت'],
            'كيا'     => ['سيراتو', 'سبورتاج', 'بيكانتو'],
            'نيسان'   => ['صني', 'باترول', 'ألتيما'],
            'مرسيدس'  => ['C200', 'E300'],
        ];

        $brand = fake()->randomElement(array_keys($cars));

        return [
            'brand'        => $brand,
            'model'        => fake()->randomElement($cars[$brand]),
            'year'         => fake()->numberBetween(2015, 2026),
            'plate_number' => fake()->unique()->numerify('#-######'),
            'color'        => fake()->randomElement(['أبيض', 'أسود', 'فضي', 'رمادي', 'أحمر', 'أزرق']),
            'daily_rate'   => fake()->randomElement([80, 100, 120, 150, 200, 250, 300, 400]),
            // "متاحة" مكررة 3 مرات، يعني 60% من السيارات تكون متاحة
            'status'       => fake()->randomElement([
                CarStatus::Available,
                CarStatus::Available,
                CarStatus::Available,
                CarStatus::Rented,
                CarStatus::Maintenance,
            ]),
            'mileage'      => fake()->numberBetween(5000, 200000),
            'notes'        => null,
        ];
    }
}
