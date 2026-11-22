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
        $this->call([
            UserSeeder::class,
            CarSeeder::class,
            CustomerSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
