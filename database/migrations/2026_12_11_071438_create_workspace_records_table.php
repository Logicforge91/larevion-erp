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
        Schema::create('workspace_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('module', 80);
            $table->string('screen', 100);
            $table->string('name', 180);
            $table->string('detail', 255)->nullable();
            $table->string('owner', 180)->nullable();
            $table->date('effective_date')->nullable();
            $table->string('status', 40)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'module', 'screen']);
            $table->index(['school_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workspace_records');
    }
};
