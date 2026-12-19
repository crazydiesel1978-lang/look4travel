<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->text('tochka_jwt')->nullable()->after('infoflot_key');
            $table->string('tochka_client_id')->nullable()->after('tochka_jwt');
            $table->string('tochka_account_id')->nullable()->after('tochka_client_id');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['tochka_jwt', 'tochka_client_id', 'tochka_account_id']);
        });
    }
};
