<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mag_travel_orders', function (Blueprint $table) {
            $table->date('check_out_on')->nullable()->after('check_in_on')->index();
            $table->string('customer_email')->nullable()->after('tourist_name')->index();
            $table->string('customer_phone')->nullable()->after('customer_email')->index();
            $table->date('customer_birth_on')->nullable()->after('customer_phone')->index();
            $table->date('passport_expires_on')->nullable()->after('customer_birth_on')->index();
            $table->date('last_pay_on')->nullable()->after('passport_expires_on')->index();
            $table->decimal('tourist_paid_amount', 15, 2)->nullable()->after('last_pay_on');
        });
    }

    public function down(): void
    {
        Schema::table('mag_travel_orders', function (Blueprint $table) {
            $table->dropColumn([
                'check_out_on',
                'customer_email',
                'customer_phone',
                'customer_birth_on',
                'passport_expires_on',
                'last_pay_on',
                'tourist_paid_amount',
            ]);
        });
    }
};
