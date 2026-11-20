<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        // أنشئ 30 عميل تجريبي
        Customer::factory()->count(30)->create();
    }
}
