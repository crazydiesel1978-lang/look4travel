<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('blog_posts')->delete();

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropUnique(['telegram_id']);
            $table->dropColumn(['telegram_id', 'telegram_url']);
        });

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->string('max_message_id', 128)->unique()->after('id');
            $table->string('max_url', 500)->nullable()->after('max_message_id');
        });
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropUnique(['max_message_id']);
            $table->dropColumn(['max_message_id', 'max_url']);
        });

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->unsignedBigInteger('telegram_id')->unique()->after('id');
            $table->string('telegram_url')->nullable()->after('telegram_id');
        });
    }
};
