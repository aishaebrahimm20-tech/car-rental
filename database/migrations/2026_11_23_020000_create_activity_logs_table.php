<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// سجل العمليات: منو دار شن ووقتاش
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();  // فارغ = زائر (محاولة دخول)
            $table->string('event', 30)->index();                 // created, updated, deleted, pickup, login...
            $table->nullableMorphs('subject');                     // العنصر اللي تغيّر (سيارة، عميل، دفعة...)
            $table->foreignId('booking_id')->nullable()->index();  // باش نجمعوا كل اللي صار في حجز معيّن
            $table->string('description', 500);
            $table->json('changes')->nullable();                   // التعديلات: القيمة القديمة والجديدة
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
