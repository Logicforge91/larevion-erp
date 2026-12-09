<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vendor_school_catalogue_tables') && ! Schema::hasTable('vendor_school_assignments')) {
            Schema::dropIfExists('vendor_school_catalogue_tables');
        }

        if (! Schema::hasTable('vendor_school_assignments')) {
            Schema::create('vendor_school_assignments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('status', 30)->default('pending')->index();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['vendor_id', 'school_id']);
                $table->index(['school_id', 'status']);
            });
        }

        if (! Schema::hasTable('vendor_product_school_mappings')) {
            Schema::create('vendor_product_school_mappings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('vendor_product_id')->constrained('vendor_products')->cascadeOnDelete();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->json('class_eligibility')->nullable();
                $table->decimal('price', 12, 2)->nullable();
                $table->string('status', 30)->default('active')->index();
                $table->timestamps();
                $table->unique(['vendor_product_id', 'school_id', 'branch_id'], 'vendor_product_school_branch_unique');
                $table->index(['vendor_id', 'school_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_product_school_mappings');
        Schema::dropIfExists('vendor_school_assignments');
    }
};
