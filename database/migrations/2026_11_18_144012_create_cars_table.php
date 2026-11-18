<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ينشئ الجدول (يتنفذ مع php artisan migrate)
    public function up(): void
    {
        Schema::create('cars', function (Blueprint $table) {
            $table->id();                                        // رقم تسلسلي
            $table->string('brand', 50);                         // الماركة
            $table->string('model', 50);                         // الموديل
            $table->unsignedSmallInteger('year');                // سنة الصنع
            $table->string('plate_number', 20)->unique();        // رقم اللوحة (ما يتكررش)
            $table->string('color', 30)->nullable();             // اللون (اختياري)
            $table->decimal('daily_rate', 10, 2);                // سعر الإيجار اليومي
            $table->string('status', 20)->default('available');  // الحالة
            $table->unsignedInteger('mileage')->default(0);      // عداد الكيلومترات
            $table->text('notes')->nullable();                   // ملاحظات
            $table->timestamps();                                // تاريخ الإضافة والتعديل
            $table->softDeletes();                               // الحذف الناعم
        });
    }

    // يمسح الجدول (لو احتجنا نتراجعوا)
    public function down(): void
    {
        Schema::dropIfExists('cars');
    }
};
