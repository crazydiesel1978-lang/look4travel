<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tochka_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id')->unique();
            $table->string('payment_id')->nullable()->index();
            $table->string('account_id')->nullable()->index();
            $table->string('direction', 16)->index();
            $table->string('status', 32)->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 8)->default('RUB');
            $table->string('document_number')->nullable();
            $table->date('document_date')->nullable()->index();
            $table->text('description')->nullable();
            $table->string('counterparty_name')->nullable();
            $table->string('counterparty_inn', 32)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tochka_transactions');
    }
};
