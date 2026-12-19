<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $mysql = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);

        Schema::create('attractions', function (Blueprint $table) use ($mysql) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $sourceUrl = $table->string('source_url', 2000)->nullable();
            if (! $mysql) {
                $sourceUrl->unique();
            }
            $table->longText('description')->nullable();
            $table->timestamps();
        });

        Schema::create('tours', function (Blueprint $table) use ($mysql) {
            $table->id();
            $sourceUrl = $table->string('source_url', 2000);
            if (! $mysql) {
                $sourceUrl->unique();
            }
            $table->string('title');
            $table->string('country')->nullable();
            $table->string('route')->nullable();
            $table->string('flight')->nullable();
            $table->string('visa')->nullable();
            $table->unsignedSmallInteger('nights')->nullable();
            $table->longText('included')->nullable();
            $table->longText('excluded')->nullable();
            $table->longText('hotels')->nullable();
            $table->longText('notes')->nullable();
            $table->timestamp('parsed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tour_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->string('day_label');
            $table->string('cities')->nullable();
            $table->longText('body')->nullable();
            $table->timestamps();
        });

        Schema::create('tour_day_attraction', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attraction_id')->constrained()->cascadeOnDelete();
            $table->unique(['tour_day_id', 'attraction_id']);
        });

        Schema::create('tour_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->string('hotel_name')->nullable();
            $table->unsignedTinyInteger('stars')->nullable();
            $table->date('depart_on')->nullable();
            $table->string('room')->nullable();
            $table->unsignedSmallInteger('nights')->nullable();
            $table->decimal('price_dbl_usd', 12, 2)->nullable();
            $table->unsignedInteger('price_dbl_rub')->nullable();
            $table->decimal('price_sngl_usd', 12, 2)->nullable();
            $table->unsignedInteger('price_sngl_rub')->nullable();
            $table->decimal('price_trpl_usd', 12, 2)->nullable();
            $table->unsignedInteger('price_trpl_rub')->nullable();
            $table->timestamps();
        });

        if ($mysql) {
            // utf8mb4 unique index cannot cover VARCHAR(2000); hash keeps URL uniqueness.
            DB::statement('ALTER TABLE `attractions` ADD UNIQUE KEY `attractions_source_url_unique` ((SHA2(`source_url`, 256)))');
            DB::statement('ALTER TABLE `tours` ADD UNIQUE KEY `tours_source_url_unique` ((SHA2(`source_url`, 256)))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_prices');
        Schema::dropIfExists('tour_day_attraction');
        Schema::dropIfExists('tour_days');
        Schema::dropIfExists('tours');
        Schema::dropIfExists('attractions');
    }
};
