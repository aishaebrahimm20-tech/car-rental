<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);                            // الاسم الكامل
            $table->string('phone', 20);                                 // رقم الهاتف
            $table->string('email', 100)->nullable();                    // البريد الإلكتروني
            $table->string('national_id', 12)->nullable()->unique();     // الرقم الوطني (لليبيين)
            $table->string('passport_number', 20)->nullable()->unique(); // رقم الجواز (للأجانب)
            $table->string('driving_license_number', 30)->unique();      // رقم رخصة القيادة
            $table->date('driving_license_expiry');                      // تاريخ انتهاء الرخصة
            $table->date('date_of_birth')->nullable();                   // تاريخ الميلاد
            $table->string('address')->nullable();                       // العنوان
            $table->text('notes')->nullable();                           // ملاحظات
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
