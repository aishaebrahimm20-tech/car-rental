<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        // 85% ليبيين (رقم وطني)، و15% أجانب (جواز سفر)
        $isLibyan = fake()->boolean(85);

        return [
            'full_name'              => fake()->name(),
            'phone'                  => '09' . fake()->randomElement(['1', '2', '4']) . fake()->numerify('#######'),
            'email'                  => fake()->boolean(60) ? fake()->unique()->numerify('client####') . '@example.com' : null,
            'national_id'            => $isLibyan ? fake()->unique()->numerify(fake()->randomElement(['1', '2']) . '###########') : null,
            'passport_number'        => $isLibyan ? null : strtoupper(fake()->unique()->bothify('??#######')),
            'driving_license_number' => fake()->unique()->numerify('DL-########'),
            'driving_license_expiry' => fake()->dateTimeBetween('-1 year', '+5 years'),
            'date_of_birth'          => fake()->dateTimeBetween('-65 years', '-20 years'),
            'address'                => fake()->randomElement(['طرابلس', 'مصراتة', 'الخمس', 'زليتن', 'بنغازي', 'الزاوية', 'سبها']),
            'notes'                  => null,
        ];
    }
}
