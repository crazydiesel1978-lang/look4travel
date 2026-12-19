<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attractions', function (Blueprint $table) {
            $table->string('type', 20)->default('sight')->index();
        });

        Schema::create('tour_day_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attraction_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->unsignedInteger('sort')->default(0);
        });

        foreach (DB::table('attractions')->whereNotNull('source_url')->get(['id', 'source_url']) as $row) {
            $path = (string) parse_url($row->source_url, PHP_URL_PATH);
            $parts = array_values(array_filter(explode('/', $path), fn ($part) => $part !== ''));
            $index = array_search('sights', $parts, true);
            if ($index !== false && isset($parts[$index + 2]) && $parts[$index + 1] === $parts[$index + 2]) {
                DB::table('attractions')->where('id', $row->id)->update(['type' => 'city']);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_day_links');

        Schema::table('attractions', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
