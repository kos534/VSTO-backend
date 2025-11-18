<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->string('license_key')->unique();
            $table->string('stripe_subscription_id')->nullable();
            $table->string('customer_email');
            $table->string('customer_name');
            $table->string('product_type'); // basic, pro, enterprise
            $table->enum('status', ['active', 'inactive', 'expired', 'cancelled'])->default('active');
            $table->integer('max_devices')->default(1);
            $table->json('features')->nullable(); // Array of enabled features
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['license_key', 'status']);
            $table->index('stripe_subscription_id');
            $table->index('customer_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('licenses');
    }
};
