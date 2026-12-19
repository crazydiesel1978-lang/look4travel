<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('infoflot_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('status', 20)->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable()->index();
            $table->json('stats')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('infoflot_payloads', function (Blueprint $table) {
            $table->string('key', 191)->primary();
            $table->longText('payload');
            $table->timestamp('synced_at')->nullable()->index();
            $table->foreignId('sync_run_id')->nullable()->constrained('infoflot_sync_runs')->nullOnDelete();
        });

        Schema::create('infoflot_ships', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('name')->nullable();
            $table->unsignedSmallInteger('type')->nullable()->index();
            $table->string('operator_name')->nullable()->index();
            $table->json('payload')->nullable();
            $table->timestamp('synced_at')->nullable();
        });

        Schema::create('infoflot_cruises', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('title')->nullable();
            $table->string('type', 40)->nullable()->index();
            $table->date('start_date')->nullable()->index();
            $table->unsignedInteger('min_price')->nullable()->index();
            $table->unsignedBigInteger('ship_id')->nullable()->index();
            $table->string('start_city')->nullable()->index();
            $table->json('card')->nullable();
            $table->timestamp('synced_at')->nullable();
        });

        Schema::create('infoflot_cruise_details', function (Blueprint $table) {
            $table->unsignedBigInteger('cruise_id')->primary();
            $table->json('payload');
            $table->timestamp('synced_at')->nullable();
        });

        Schema::create('infoflot_promos', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('ids', 500)->nullable();
            $table->unsignedInteger('cruise_count')->default(0);
            $table->text('text')->nullable();
            $table->timestamp('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('infoflot_promos');
        Schema::dropIfExists('infoflot_cruise_details');
        Schema::dropIfExists('infoflot_cruises');
        Schema::dropIfExists('infoflot_ships');
        Schema::dropIfExists('infoflot_payloads');
        Schema::dropIfExists('infoflot_sync_runs');
    }
};
