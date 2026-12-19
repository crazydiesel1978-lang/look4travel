<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique();
            $table->boolean('is_popular')->default(false);
        });

        foreach (DB::table('tours')->orderBy('id')->get() as $tour) {
            $base = Str::slug($tour->title) ?: 'tour';
            $slug = $base;
            $n = 2;

            while (DB::table('tours')->where('slug', $slug)->where('id', '!=', $tour->id)->exists()) {
                $slug = $base.'-'.$n;
                $n++;
            }

            DB::table('tours')->where('id', $tour->id)->update([
                'slug' => $slug,
                'is_popular' => true,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['slug', 'is_popular']);
        });
    }
};
