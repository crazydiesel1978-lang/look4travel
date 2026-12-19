<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mag_travel_orders', function (Blueprint $table) {
            $table->string('supplier_booking_code')->nullable()->after('agreement_code')->index();
        });
    }

    public function down(): void
    {
        Schema::table('mag_travel_orders', function (Blueprint $table) {
            $table->dropColumn('supplier_booking_code');
        });
    }
};
