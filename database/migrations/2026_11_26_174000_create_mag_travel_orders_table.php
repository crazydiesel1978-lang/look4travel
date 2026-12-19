<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mag_travel_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mag_id')->unique();
            $table->string('agreement_code')->index();
            $table->string('tourist_name')->nullable()->index();
            $table->decimal('tourist_amount', 15, 2)->default(0);
            $table->decimal('operator_amount', 15, 2)->default(0);
            $table->decimal('planned_profit', 15, 2)->default(0);
            $table->decimal('fact_profit', 15, 2)->default(0);
            $table->decimal('total_price', 15, 2)->nullable();
            $table->decimal('net_cost', 15, 2)->nullable();
            $table->string('currency', 16)->nullable();
            $table->string('status_name')->nullable()->index();
            $table->string('operator_pay_status')->nullable();
            $table->string('supplier')->nullable();
            $table->string('country')->nullable();
            $table->date('created_on')->nullable()->index();
            $table->date('check_in_on')->nullable()->index();
            $table->json('payload')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mag_travel_orders');
    }
};
