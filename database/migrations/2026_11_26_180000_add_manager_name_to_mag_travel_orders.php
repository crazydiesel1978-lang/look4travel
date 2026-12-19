<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mag_travel_orders', function (Blueprint $table) {
            $table->string('manager_name')->nullable()->after('tourist_name')->index();
        });
    }

    public function down(): void
    {
        Schema::table('mag_travel_orders', function (Blueprint $table) {
            $table->dropColumn('manager_name');
        });
    }
};
