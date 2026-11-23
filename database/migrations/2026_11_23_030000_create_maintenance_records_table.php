<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// سجل صيانة السيارات: شن تدار، بكم، ووين، والموعد الجاي
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();                  // الموظف اللي سجّلها
            $table->string('type', 30)->index();
            $table->string('description', 255);                          // شن تدار بالضبط
            $table->decimal('cost', 10, 2)->default(0);
            $table->unsignedInteger('mileage')->nullable();               // العداد وقت الصيانة
            $table->date('performed_at')->index();
            $table->string('garage', 100)->nullable();                    // الورشة
            $table->date('next_due_date')->nullable();                    // الموعد الجاي بالتاريخ
            $table->unsignedInteger('next_due_mileage')->nullable();      // أو بالعداد
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['car_id', 'type', 'performed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_records');
    }
};
