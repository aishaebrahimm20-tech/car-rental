<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فحص السيارة بالصور عند التسليم والإرجاع
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);                       // pickup / return
            $table->foreignId('user_id')->constrained();      // الموظف اللي دار الفحص
            $table->unsignedTinyInteger('fuel_level');        // 0 فارغ ... 4 ممتلئ
            $table->json('checklist');                        // البنود: سليم / فيه مشكلة
            $table->text('notes')->nullable();                // الأضرار والملاحظات
            $table->timestamps();

            $table->unique(['booking_id', 'type']);           // فحص واحد من كل نوع للحجز
        });

        Schema::create('inspection_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_id')->constrained()->cascadeOnDelete();
            $table->string('position', 20);                   // front, back, right, left, interior, dashboard, extra
            $table->string('path');                           // مكان الصورة (مجلد خاص، مش عام)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_photos');
        Schema::dropIfExists('inspections');
    }
};
