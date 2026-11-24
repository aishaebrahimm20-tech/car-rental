<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * بيانات التجربة والعرض (Demo) كاملة:
     * php artisan migrate:fresh --seed
     *
     * ⚠️ للتطوير والعرض فقط. لا تشغّله أبدًا عند زبون حقيقي (يمسح كل البيانات).
     */
    public function run(): void
    {
        // حماية: ما يشتغلش أبدًا عند زبون (وضع production)، حتى لو حد كتب db:seed بالغلط
        if (app()->isProduction()) {
            $this->command->error('البيانات التجريبية ممنوعة في وضع production (عند الزبون).');

            return;
        }

        $this->call([
            UserSeeder::class,
            CarSeeder::class,
            CustomerSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
