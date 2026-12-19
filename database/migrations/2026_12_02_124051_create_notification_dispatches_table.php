<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_rule_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('mag_travel_order_id')->nullable()->index();
            $table->unsignedBigInteger('mag_id')->nullable()->index();
            $table->string('recipient_email')->nullable();
            $table->string('recipient_phone')->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('status')->default('sent')->index();
            $table->string('dedupe_key')->unique();
            $table->date('trigger_on')->nullable()->index();
            $table->text('error_message')->nullable();
            $table->json('context')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_dispatches');
    }
};
