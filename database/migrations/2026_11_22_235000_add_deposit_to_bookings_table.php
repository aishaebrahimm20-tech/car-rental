<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// التأمين (العربون المسترد): مبلغ يدفعه العميل ويرجعله لما يرجّع السيارة سليمة
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('deposit_amount', 10, 2)->default(0)->after('total_amount');   // مبلغ التأمين
            $table->decimal('deposit_deducted', 10, 2)->default(0)->after('deposit_amount'); // المخصوم منه (أضرار، وقود...)
            $table->string('deposit_notes', 500)->nullable()->after('deposit_deducted');      // سبب الخصم
            $table->timestamp('deposit_settled_at')->nullable()->after('deposit_notes');       // متى تمت التسوية
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['deposit_amount', 'deposit_deducted', 'deposit_notes', 'deposit_settled_at']);
        });
    }
};
