<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mag_travel_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_mag_id')->nullable()->after('tourist_name');
            $table->string('customer_first_name')->nullable()->after('customer_mag_id');
            $table->string('customer_middle_name')->nullable()->after('customer_first_name');
        });
    }

    public function down(): void
    {
        Schema::table('mag_travel_orders', function (Blueprint $table) {
            $table->dropColumn(['customer_mag_id', 'customer_first_name', 'customer_middle_name']);
        });
    }
};
