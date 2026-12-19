<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->unsignedInteger('price_from_rub')->nullable()->after('nights');
            $table->unsignedInteger('price_from_usd')->nullable()->after('price_from_rub');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['price_from_rub', 'price_from_usd']);
        });
    }
};
