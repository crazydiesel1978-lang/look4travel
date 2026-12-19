<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->text('max_bot_token')->nullable()->after('metrika_oauth_token');
            $table->string('max_chat_id', 64)->nullable()->after('max_bot_token');
            $table->string('max_webhook_secret', 256)->nullable()->after('max_chat_id');
            $table->string('max_channel_url', 255)->nullable()->after('max_webhook_secret');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['max_bot_token', 'max_chat_id', 'max_webhook_secret', 'max_channel_url']);
        });
    }
};
