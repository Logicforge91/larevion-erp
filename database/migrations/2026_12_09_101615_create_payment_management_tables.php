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
        $this->createTable('payment_gateway_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('account_key', 80);
            $table->string('provider', 40);
            $table->string('display_name', 120);
            $table->string('mode', 20)->default('test');
            $table->string('merchant_id', 150)->nullable();
            $table->text('credentials')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(['school_id', 'account_key']);
            $table->index(['school_id', 'provider', 'is_active']);
        });

        $this->createTable('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('fee_invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_gateway_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payment_number', 60);
            $table->string('idempotency_key', 120)->nullable();
            $table->string('provider', 40);
            $table->string('payment_method', 30)->default('online');
            $table->char('currency', 3);
            $table->unsignedBigInteger('amount_minor');
            $table->string('status', 30)->default('pending')->index();
            $table->string('provider_order_id', 150)->nullable();
            $table->string('provider_payment_id', 150)->nullable();
            $table->string('transaction_reference', 150)->nullable();
            $table->string('failure_code', 80)->nullable();
            $table->text('failure_message')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('initiated_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'payment_number']);
            $table->unique(['school_id', 'idempotency_key']);
            $table->unique(['school_id', 'provider', 'provider_order_id']);
            $table->index(['school_id', 'fee_invoice_id', 'status']);
            $table->index(['school_id', 'provider_payment_id']);
        });

        $this->createTable('payment_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_gateway_account_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('attempt_number');
            $table->string('gateway_order_id', 150)->nullable();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('status', 30)->default('created')->index();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->string('failure_code', 80)->nullable();
            $table->text('failure_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['payment_id', 'attempt_number']);
            $table->index(['school_id', 'gateway_order_id']);
        });

        $this->createTable('payment_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('transaction_type', 20)->default('charge');
            $table->string('provider', 40);
            $table->string('provider_transaction_id', 150)->nullable();
            $table->string('transaction_reference', 150)->nullable();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('status', 30)->default('succeeded')->index();
            $table->json('raw_payload')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'provider', 'provider_transaction_id'], 'payment_tx_provider_unique');
            $table->index(['school_id', 'payment_id', 'transaction_type']);
            $table->index(['school_id', 'processed_at']);
        });

        // MySQL can leave the new table behind when creating its indexes fails.
        // Complete that index on retry instead of silently accepting a partial table.
        if (Schema::hasTable('payment_transactions') && ! Schema::hasIndex('payment_transactions', 'payment_tx_provider_unique')) {
            Schema::table('payment_transactions', function (Blueprint $table): void {
                $table->unique(['school_id', 'provider', 'provider_transaction_id'], 'payment_tx_provider_unique');
            });
        }

        $this->createTable('payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('allocation_type', 20)->default('invoice');
            $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('allocated_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['payment_id', 'fee_invoice_id']);
            $table->index(['school_id', 'fee_invoice_id']);
        });

        $this->createTable('payment_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_gateway_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 40);
            $table->string('event_id', 180);
            $table->string('event_type', 100)->nullable();
            $table->string('signature', 255)->nullable();
            $table->json('payload');
            $table->string('status', 30)->default('received')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_id']);
            $table->index(['school_id', 'status']);
        });

        $this->createTable('payment_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('receipt_number', 60);
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'receipt_number']);
            $table->unique('payment_id');
            $table->index(['school_id', 'issued_at']);
        });

        $this->createTable('refund_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->text('reason');
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'payment_id', 'status']);
        });

        $this->createTable('refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('refund_request_id')->constrained()->cascadeOnDelete();
            $table->string('refund_number', 60);
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('provider', 40);
            $table->string('provider_refund_id', 150)->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->text('failure_message')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'refund_number']);
            $table->unique(['provider', 'provider_refund_id']);
            $table->index(['school_id', 'payment_id', 'status']);
        });

        $this->createTable('payment_reconciliations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 40);
            $table->string('external_reference', 180);
            $table->date('statement_date');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('status', 30)->default('unmatched')->index();
            $table->foreignId('matched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('matched_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'provider', 'external_reference'], 'payment_recon_external_unique');
            $table->index(['school_id', 'statement_date', 'status'], 'payment_recon_date_status_index');
        });

        if (Schema::hasTable('payment_reconciliations') && ! Schema::hasIndex('payment_reconciliations', 'payment_recon_external_unique')) {
            Schema::table('payment_reconciliations', function (Blueprint $table): void {
                $table->unique(['school_id', 'provider', 'external_reference'], 'payment_recon_external_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['payment_reconciliations', 'refunds', 'refund_requests', 'payment_receipts', 'payment_webhook_events', 'payment_allocations', 'payment_transactions', 'payment_attempts', 'payments', 'payment_gateway_accounts'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function createTable(string $name, Closure $definition): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $definition);
        }
    }
};
