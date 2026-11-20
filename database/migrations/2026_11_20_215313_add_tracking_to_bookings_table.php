<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('pickup_mileage')->nullable()->after('total_amount'); // العداد عند التسليم
            $table->unsignedInteger('return_mileage')->nullable()->after('pickup_mileage'); // العداد عند الاستلام
            $table->timestamp('picked_up_at')->nullable()->after('return_mileage');       // وقت التسليم
            $table->timestamp('returned_at')->nullable()->after('picked_up_at');          // وقت الاستلام
            $table->timestamp('cancelled_at')->nullable()->after('returned_at');          // وقت الإلغاء
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['pickup_mileage', 'return_mileage', 'picked_up_at', 'returned_at', 'cancelled_at']);
        });
    }
};
