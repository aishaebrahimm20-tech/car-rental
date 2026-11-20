<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            // الربط بالجداول الثانية (مفاتيح أجنبية)
            $table->foreignId('customer_id')->constrained()->restrictOnDelete(); // العميل
            $table->foreignId('car_id')->constrained()->restrictOnDelete();      // السيارة
            $table->foreignId('user_id')->constrained()->restrictOnDelete();     // الموظف اللي عمل الحجز

            $table->date('start_date');                       // تاريخ الاستلام
            $table->date('end_date');                         // تاريخ الإرجاع
            $table->unsignedSmallInteger('days');             // عدد الأيام
            $table->decimal('daily_rate', 10, 2);             // سعر اليوم وقت الحجز
            $table->decimal('total_amount', 10, 2);           // المبلغ الإجمالي
            $table->string('status', 20)->default('confirmed'); // الحالة
            $table->text('notes')->nullable();                // ملاحظات
            $table->timestamps();

            // فهرس يسرّع البحث عن تداخل الحجوزات
            $table->index(['car_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
