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
        Schema::create('vendors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('business_name');
            $table->string('slug')->unique();
            $table->string('email')->index();
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->string('tax_id', 80)->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_holder')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_routing_code', 40)->nullable();
            $table->decimal('commission_rate', 5, 2)->default(10);
            $table->string('status', 30)->default('pending')->index();
            $table->timestamps();
        });

        Schema::create('vendor_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 80);
            $table->string('name');
            $table->string('category')->index();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->decimal('cost', 12, 2)->default(0);
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(5);
            $table->string('status', 30)->default('pending')->index();
            $table->boolean('is_school_eligible')->default(true)->index();
            $table->timestamps();
            $table->unique(['vendor_id', 'sku']);
            $table->index(['vendor_id', 'status', 'name']);
        });

        Schema::create('marketplace_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('order_number', 40)->unique();
            $table->string('status', 30)->default('new')->index();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('total', 12, 2);
            $table->text('delivery_address');
            $table->string('payment_method', 30)->default('invoice');
            $table->timestamps();
            $table->index(['school_id', 'created_at']);
        });

        Schema::create('vendor_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketplace_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->foreignId('vendor_product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('commission_amount', 12, 2)->default(0);
            $table->decimal('vendor_amount', 12, 2)->default(0);
            $table->string('status', 30)->default('new')->index();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamps();
            $table->index(['vendor_id', 'status', 'created_at']);
        });

        Schema::create('inventory_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('quantity_change');
            $table->unsignedInteger('quantity_before');
            $table->unsignedInteger('quantity_after');
            $table->string('reason');
            $table->timestamps();
            $table->index(['vendor_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_adjustments');
        Schema::dropIfExists('vendor_order_items');
        Schema::dropIfExists('marketplace_orders');
        Schema::dropIfExists('vendor_products');
        Schema::dropIfExists('vendors');
    }
};
