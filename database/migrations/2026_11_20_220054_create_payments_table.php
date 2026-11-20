<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete(); // الحجز
            $table->foreignId('user_id')->constrained()->restrictOnDelete();    // الموظف اللي استلم
            $table->decimal('amount', 10, 2);                                   // المبلغ
            $table->string('method', 20);                                       // طريقة الدفع
            $table->date('paid_at');                                            // تاريخ الدفع
            $table->string('notes', 500)->nullable();                           // ملاحظات (رقم الصك مثلًا)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
