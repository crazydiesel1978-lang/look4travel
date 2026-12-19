<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payment_type_memories', function (Blueprint $table) {
            $table->id();
            $table->string('basis_hash', 64)->unique();
            $table->text('basis_text');
            $table->foreignId('payment_type_id')->constrained('payment_types')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::table('tochka_transactions', function (Blueprint $table) {
            $table->foreignId('payment_type_id')
                ->nullable()
                ->after('direction')
                ->constrained('payment_types')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tochka_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_type_id');
        });

        Schema::dropIfExists('payment_type_memories');
        Schema::dropIfExists('payment_types');
    }
};
