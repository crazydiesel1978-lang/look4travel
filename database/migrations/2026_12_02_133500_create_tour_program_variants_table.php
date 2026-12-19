<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_program_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->string('title');
            $table->unsignedSmallInteger('days_count')->nullable();
            $table->unsignedSmallInteger('nights')->nullable();
            $table->unsignedTinyInteger('weekday')->nullable()->comment('0=Sun .. 6=Sat, Carbon dayOfWeek');
            $table->string('weekday_label')->nullable();
            $table->timestamps();

            $table->index(['tour_id', 'sort']);
        });

        Schema::table('tour_days', function (Blueprint $table) {
            $table->foreignId('tour_program_variant_id')
                ->nullable()
                ->after('tour_id')
                ->constrained('tour_program_variants')
                ->nullOnDelete();
        });

        Schema::table('tour_prices', function (Blueprint $table) {
            $table->foreignId('tour_program_variant_id')
                ->nullable()
                ->after('tour_id')
                ->constrained('tour_program_variants')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tour_prices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tour_program_variant_id');
        });

        Schema::table('tour_days', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tour_program_variant_id');
        });

        Schema::dropIfExists('tour_program_variants');
    }
};
