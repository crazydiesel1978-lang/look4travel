<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('mag_oauth_name')->nullable()->after('tochka_account_id');
            $table->text('mag_client_secret')->nullable()->after('mag_oauth_name');
            $table->text('mag_access_token')->nullable()->after('mag_client_secret');
            $table->timestamp('mag_token_expires_at')->nullable()->after('mag_access_token');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn([
                'mag_oauth_name',
                'mag_client_secret',
                'mag_access_token',
                'mag_token_expires_at',
            ]);
        });
    }
};
