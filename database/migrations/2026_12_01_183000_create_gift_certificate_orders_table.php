<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gift_certificate_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->unsignedInteger('amount');
            $table->string('buyer_name', 120);
            $table->string('buyer_phone', 40);
            $table->string('buyer_email', 180);
            $table->string('recipient_name', 120)->nullable();
            $table->text('wishes')->nullable();
            $table->text('comment')->nullable();
            $table->string('mode', 16);
            $table->string('status', 32)->default('new')->index();
            $table->json('payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_certificate_orders');
    }
};
