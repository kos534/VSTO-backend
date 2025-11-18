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
            $table->string('product_name');
            $table->string('customer_email');
            $table->string('customer_name');
            $table->enum('license_type', ['trial', 'standard', 'premium', 'enterprise']);
            $table->enum('status', ['active', 'expired', 'suspended', 'revoked'])->default('active');
            $table->date('expires_at')->nullable();
            $table->integer('max_activations')->default(1);
            $table->integer('current_activations')->default(0);
            $table->json('allowed_domains')->nullable(); // Array of allowed domains/IPs
            $table->json('features')->nullable(); // License features/permissions
            $table->text('notes')->nullable();
            $table->timestamp('last_validated_at')->nullable();
            $table->string('validation_token')->unique()->nullable();
            $table->timestamps();
            
            $table->index(['license_key', 'status']);
            $table->index(['customer_email']);
            $table->index(['expires_at']);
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
