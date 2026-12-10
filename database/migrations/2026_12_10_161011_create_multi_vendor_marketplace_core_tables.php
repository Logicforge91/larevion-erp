<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->string('document_type', 60);
            $table->string('document_number', 120)->nullable();
            $table->string('file_path');
            $table->string('original_name', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['vendor_id', 'status']);
        });

        Schema::create('product_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->unique(['vendor_id', 'slug']);
        });

        Schema::table('vendor_products', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->after('vendor_id')->constrained('product_categories')->nullOnDelete();
            $table->string('approval_status', 30)->default('active')->after('status')->index();
            $table->foreignId('approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->timestamp('published_at')->nullable()->after('approved_at');
        });

        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_product_id')->constrained('vendor_products')->cascadeOnDelete();
            $table->string('sku', 80);
            $table->string('name', 160);
            $table->json('attributes')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->decimal('cost', 12, 2)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(['vendor_product_id', 'sku']);
        });

        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_product_id')->constrained('vendor_products')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('alt_text', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->index(['vendor_product_id', 'sort_order']);
        });

        Schema::create('inventories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignId('vendor_product_id')->constrained('vendor_products')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->cascadeOnDelete();
            $table->string('warehouse_code', 80)->default('default');
            $table->unsignedInteger('quantity_on_hand')->default(0);
            $table->unsignedInteger('quantity_reserved')->default(0);
            $table->unsignedInteger('reorder_level')->default(5);
            $table->timestamps();
            $table->unique(['vendor_product_id', 'product_variant_id', 'warehouse_code'], 'inventory_product_variant_warehouse_unique');
            $table->index(['vendor_id', 'quantity_on_hand', 'quantity_reserved']);
        });

        Schema::create('carts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('buyer_user_id')->constrained('users')->cascadeOnDelete();
            $table->char('currency', 3)->default('INR');
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'buyer_user_id', 'status'], 'active_cart_buyer_unique');
        });

        Schema::create('cart_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignId('vendor_product_id')->constrained('vendor_products')->restrictOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_minor');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['cart_id', 'vendor_product_id', 'product_variant_id'], 'cart_product_variant_unique');
            $table->index(['vendor_id', 'cart_id']);
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('cart_id')->nullable()->constrained('carts')->nullOnDelete();
            $table->string('order_number', 60)->unique();
            $table->string('status', 30)->default('pending_payment')->index();
            $table->string('payment_status', 30)->default('pending')->index();
            $table->char('currency', 3)->default('INR');
            $table->unsignedBigInteger('subtotal_minor');
            $table->unsignedBigInteger('discount_minor')->default(0);
            $table->unsignedBigInteger('shipping_minor')->default(0);
            $table->unsignedBigInteger('total_minor');
            $table->text('delivery_address');
            $table->string('payment_method', 40)->default('invoice');
            $table->string('payment_reference', 180)->nullable();
            $table->timestamps();
            $table->index(['school_id', 'buyer_user_id', 'created_at']);
        });

        Schema::create('vendor_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->string('sub_order_number', 70)->unique();
            $table->string('status', 30)->default('new')->index();
            $table->unsignedBigInteger('subtotal_minor');
            $table->unsignedBigInteger('commission_minor')->default(0);
            $table->unsignedBigInteger('vendor_total_minor');
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'vendor_id']);
            $table->index(['vendor_id', 'status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_order_id')->constrained('vendor_orders')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignId('vendor_product_id')->constrained('vendor_products')->restrictOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_minor');
            $table->unsignedBigInteger('total_minor');
            $table->string('status', 30)->default('new')->index();
            $table->timestamps();
            $table->index(['vendor_id', 'status', 'created_at']);
        });

        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_order_id')->constrained('vendor_orders')->cascadeOnDelete();
            $table->string('carrier', 100)->nullable();
            $table->string('tracking_number', 180)->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['vendor_order_id', 'tracking_number']);
        });

        Schema::create('stock_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_id')->constrained('inventories')->cascadeOnDelete();
            $table->foreignId('cart_id')->nullable()->constrained('carts')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->cascadeOnDelete();
            $table->string('reservation_key', 120);
            $table->unsignedInteger('quantity');
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->unique(['reservation_key', 'inventory_id']);
            $table->index(['inventory_id', 'status', 'expires_at']);
        });

        Schema::create('order_returns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('vendor_order_id')->constrained('vendor_orders')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('reason', 180);
            $table->string('status', 30)->default('pending')->index();
            $table->text('decision_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['vendor_order_id', 'status']);
        });

        Schema::table('refunds', function (Blueprint $table): void {
            $table->foreignId('marketplace_order_id')->nullable()->after('refund_request_id')->constrained('orders')->nullOnDelete();
            $table->foreignId('order_return_id')->nullable()->after('marketplace_order_id')->constrained('order_returns')->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->after('order_return_id')->constrained('order_items')->nullOnDelete();
        });

        Schema::create('commissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('vendor_order_id')->constrained('vendor_orders')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->decimal('rate', 5, 2);
            $table->unsignedBigInteger('gross_minor');
            $table->unsignedBigInteger('commission_minor');
            $table->unsignedBigInteger('vendor_net_minor');
            $table->string('status', 30)->default('pending')->index();
            $table->timestamps();
            $table->unique('order_item_id');
            $table->index(['vendor_id', 'status', 'created_at']);
        });

        Schema::create('vendor_settlements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->string('settlement_number', 70)->unique();
            $table->date('period_starts_on');
            $table->date('period_ends_on');
            $table->unsignedBigInteger('gross_minor')->default(0);
            $table->unsignedBigInteger('commission_minor')->default(0);
            $table->unsignedBigInteger('net_minor')->default(0);
            $table->string('status', 30)->default('pending')->index();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['vendor_id', 'status', 'period_ends_on']);
        });

        Schema::create('settlement_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_settlement_id')->constrained('vendor_settlements')->cascadeOnDelete();
            $table->foreignId('commission_id')->constrained('commissions')->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->timestamps();
            $table->unique(['vendor_settlement_id', 'commission_id']);
        });

        Schema::create('offers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('vendor_product_id')->nullable()->constrained('vendor_products')->cascadeOnDelete();
            $table->foreignId('product_category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('name', 160);
            $table->string('code', 80)->nullable();
            $table->string('discount_type', 20)->default('percentage');
            $table->unsignedBigInteger('discount_value_minor')->default(0);
            $table->decimal('discount_rate', 5, 2)->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('uses_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->index(['vendor_id', 'status', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->dropForeign(['marketplace_order_id']);
            $table->dropForeign(['order_return_id']);
            $table->dropForeign(['order_item_id']);
            $table->dropColumn(['marketplace_order_id', 'order_return_id', 'order_item_id']);
        });

        Schema::table('vendor_products', function (Blueprint $table): void {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['category_id', 'approval_status', 'approved_by', 'approved_at', 'published_at']);
        });

        foreach (['offers', 'settlement_items', 'vendor_settlements', 'commissions', 'order_returns', 'stock_reservations', 'shipments', 'order_items', 'vendor_orders', 'orders', 'cart_items', 'carts', 'inventories', 'product_images', 'product_variants', 'product_categories', 'vendor_documents'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
