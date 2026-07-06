<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_labels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('carrier')->default('USPS');
            $table->string('service')->nullable();
            $table->string('tracking_number')->nullable()->index();
            $table->string('label_format')->default('PDF');
            $table->string('label_path')->nullable();
            $table->unsignedInteger('postage_cents')->default(0);
            $table->string('currency', 3)->default('USD');
            $table->json('usps_payload')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_labels');
    }
};
