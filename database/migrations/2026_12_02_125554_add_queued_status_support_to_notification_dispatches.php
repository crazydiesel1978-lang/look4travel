<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_dispatches', function (Blueprint $table) {
            $table->string('campaign_id')->nullable()->after('dedupe_key')->index();
            $table->unsignedInteger('queue_position')->nullable()->after('campaign_id');
        });
    }

    public function down(): void
    {
        Schema::table('notification_dispatches', function (Blueprint $table) {
            $table->dropColumn(['campaign_id', 'queue_position']);
        });
    }
};
