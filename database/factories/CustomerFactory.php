<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * بيانات تجريبية واقعية لعملاء ليبيين (للـ Demo والاختبارات)
 *
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    private const MALE = ['محمد', 'أحمد', 'علي', 'عمر', 'عبدالله', 'مصطفى', 'خالد', 'سالم', 'إبراهيم', 'يوسف', 'عبدالرحمن', 'مفتاح', 'صالح', 'طارق', 'أنس', 'حمزة', 'معاذ', 'أسامة'];

    private const FEMALE = ['فاطمة', 'عائشة', 'مريم', 'خديجة', 'سارة', 'نور', 'هدى', 'أسماء', 'آمنة', 'زينب', 'رحاب', 'سلمى', 'إيمان', 'هاجر'];

    private const FATHERS = ['محمد', 'علي', 'أحمد', 'سالم', 'عمر', 'مصطفى', 'عبدالسلام', 'الهادي', 'رمضان', 'ميلاد', 'عبدالحميد', 'الطاهر'];

    private const FAMILIES = ['الورفلي', 'المصراتي', 'الزليتني', 'الطرابلسي', 'القماطي', 'الشريف', 'الفيتوري', 'المحمودي', 'السويحلي', 'البرعصي', 'العبيدي', 'الترهوني', 'الغرياني', 'الزنتاني', 'الفقيه', 'بن عيسى', 'الككلي', 'الهمالي'];

    // عملاء أجانب (بجواز سفر)
    private const FOREIGNERS = ['محمود حسن عبدالعزيز', 'أيمن صلاح الدين', 'وليد بن عمار', 'كريم الطرابلسي التونسي', 'سامي عبدالفتاح', 'هشام بوزيد'];

    private const ADDRESSES = ['طرابلس - حي الأندلس', 'طرابلس - سوق الجمعة', 'طرابلس - تاجوراء', 'طرابلس - جنزور', 'مصراتة', 'الخمس', 'زليتن', 'بنغازي', 'الزاوية', 'سبها', 'غريان', 'ترهونة'];

    public function definition(): array
    {
        // 85% ليبيين (رقم وطني)، و15% أجانب (جواز سفر)
        $isLibyan = fake()->boolean(85);
        $isMale = fake()->boolean(70);
        $birth = fake()->dateTimeBetween('-65 years', '-20 years');

        if ($isLibyan) {
            $first = fake()->randomElement($isMale ? self::MALE : self::FEMALE);
            $name = $first.' '.fake()->randomElement(self::FATHERS).' '.fake()->randomElement(self::FAMILIES);

            // تركيبة الرقم الوطني: [الجنس 1|2][سنة الميلاد][7 خانات]
            $nationalId = ($isMale ? '1' : '2').$birth->format('Y').fake()->unique()->numerify('#######');
        } else {
            $name = fake()->randomElement(self::FOREIGNERS);
            $nationalId = null;
        }

        return [
            'full_name' => $name,
            'phone' => '09'.fake()->randomElement(['1', '2', '3', '4']).fake()->numerify('#######'),
            'email' => fake()->boolean(30) ? fake()->unique()->numerify('client####').'@example.com' : null,
            'national_id' => $nationalId,
            'passport_number' => $isLibyan ? null : strtoupper(fake()->unique()->bothify('??#######')),
            'driving_license_number' => fake()->unique()->numerify('DL-########'),
            'driving_license_expiry' => fake()->dateTimeBetween('-6 months', '+5 years'),
            'date_of_birth' => $birth,
            'address' => fake()->randomElement(self::ADDRESSES),
            'notes' => null,
        ];
    }
}
