<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('metrika_counter_id', 32)->nullable()->after('mail_from_name');
            $table->text('metrika_oauth_token')->nullable()->after('metrika_counter_id');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn([
                'metrika_counter_id',
                'metrika_oauth_token',
            ]);
        });
    }
};
