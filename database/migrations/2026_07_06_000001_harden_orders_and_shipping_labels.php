<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('access_token', 64)->nullable()->after('order_number');
            $table->index('access_token');
        });

        Schema::table('shipping_labels', function (Blueprint $table) {
            $table->renameColumn('usps_payload', 'carrier_payload');
            $table->string('label_source')->default('unknown')->after('label_format');
        });
    }

    public function down(): void
    {
        Schema::table('shipping_labels', function (Blueprint $table) {
            $table->renameColumn('carrier_payload', 'usps_payload');
            $table->dropColumn('label_source');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['access_token']);
            $table->dropColumn('access_token');
        });
    }
};
