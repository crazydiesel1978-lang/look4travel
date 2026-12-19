<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('managers', function (Blueprint $table) {
            $table->id();
            $table->string('mag_name')->unique();
            $table->string('display_name');
            $table->string('title')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        $now = now();
        foreach ([
            ['mag_name' => 'Маркова Ю. П.', 'display_name' => 'Юлия Маркова', 'title' => 'Менеджер по туризму', 'email' => 'order@look4travel.ru'],
            ['mag_name' => 'Ермолаев А.', 'display_name' => 'Александр Ермолаев', 'title' => 'Менеджер по туризму', 'email' => 'order@look4travel.ru'],
            ['mag_name' => 'Марченко О.', 'display_name' => 'Ольга Марченко', 'title' => 'Менеджер по туризму', 'email' => 'order@look4travel.ru'],
        ] as $i => $row) {
            DB::table('managers')->insert([
                ...$row,
                'phone' => null,
                'photo_path' => null,
                'is_active' => true,
                'sort' => ($i + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('managers');
    }
};
