<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_dispatches', function (Blueprint $table) {
            $table->uuid('tracking_token')->nullable()->unique()->after('rendered_html');
            $table->timestamp('opened_at')->nullable()->index()->after('sent_at');
            $table->unsignedInteger('open_count')->default(0)->after('opened_at');
            $table->timestamp('unsubscribed_at')->nullable()->index()->after('open_count');
        });
    }

    public function down(): void
    {
        Schema::table('notification_dispatches', function (Blueprint $table) {
            $table->dropColumn(['tracking_token', 'opened_at', 'open_count', 'unsubscribed_at']);
        });
    }
};
