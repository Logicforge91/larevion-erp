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
        Schema::create('notification_delivery_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('notification_id', 100)->nullable();
            $table->string('idempotency_key', 150)->nullable();
            $table->string('channel', 30);
            $table->string('category', 60)->default('general');
            $table->string('template_key', 120)->nullable();
            $table->string('recipient', 320)->nullable();
            $table->string('subject', 180)->nullable();
            $table->text('message');
            $table->string('provider', 60)->nullable();
            $table->string('provider_message_id', 180)->nullable();
            $table->json('payload')->nullable();
            $table->string('status', 30)->default('queued')->index();
            $table->string('failure_reason', 500)->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
            $table->index(['tenant_id', 'channel', 'status']);
            $table->index(['notification_id', 'channel']);
            $table->unique(['user_id', 'channel', 'idempotency_key'], 'notification_delivery_idempotency_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_delivery_logs');
    }
};
