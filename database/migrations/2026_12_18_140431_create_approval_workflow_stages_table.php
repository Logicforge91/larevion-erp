<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_workflow_stages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('approval_workflow_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedSmallInteger('position');
            $table->string('approver_type', 30)->default('role');
            $table->string('approver_value', 150);
            $table->unsignedSmallInteger('minimum_approvals')->default(1);
            $table->unsignedInteger('sla_hours')->nullable();
            $table->json('conditions')->nullable();
            $table->timestamps();
            $table->unique(['approval_workflow_id', 'position']);
            $table->index(['approver_type', 'approver_value']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_workflow_stages');
    }
};
