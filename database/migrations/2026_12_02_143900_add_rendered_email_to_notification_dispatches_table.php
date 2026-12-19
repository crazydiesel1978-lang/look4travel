<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_dispatches', function (Blueprint $table) {
            $table->string('rendered_subject')->nullable()->after('error_message');
            $table->longText('rendered_html')->nullable()->after('rendered_subject');
        });
    }

    public function down(): void
    {
        Schema::table('notification_dispatches', function (Blueprint $table) {
            $table->dropColumn(['rendered_subject', 'rendered_html']);
        });
    }
};
