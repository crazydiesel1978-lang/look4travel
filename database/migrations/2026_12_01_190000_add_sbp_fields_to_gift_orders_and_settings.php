<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gift_certificate_orders', function (Blueprint $table) {
            $table->string('sbp_qrc_id', 64)->nullable()->unique()->after('payload');
            $table->text('sbp_payload')->nullable()->after('sbp_qrc_id');
            $table->longText('sbp_qr_image')->nullable()->after('sbp_payload');
            $table->string('sbp_operation_id', 64)->nullable()->after('sbp_qr_image');
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('tochka_merchant_id', 32)->nullable()->after('tochka_account_id');
            $table->string('tochka_customer_code', 64)->nullable()->after('tochka_merchant_id');
        });
    }

    public function down(): void
    {
        Schema::table('gift_certificate_orders', function (Blueprint $table) {
            $table->dropColumn(['sbp_qrc_id', 'sbp_payload', 'sbp_qr_image', 'sbp_operation_id']);
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['tochka_merchant_id', 'tochka_customer_code']);
        });
    }
};
