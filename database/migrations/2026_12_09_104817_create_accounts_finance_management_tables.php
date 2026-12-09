<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('financial_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('open');
            $table->boolean('is_current')->default(false);
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'name']);
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'is_current']);
        });

        $this->createTable('account_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 30);
            $table->string('account_type', 20);
            $table->string('normal_balance', 10);
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'code']);
            $table->index(['school_id', 'account_type']);
        });

        $this->createTable('chart_of_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_group_id')->constrained('account_groups')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->string('name', 150);
            $table->string('code', 30);
            $table->string('account_type', 20);
            $table->string('normal_balance', 10);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'code']);
            $table->index(['school_id', 'account_type', 'is_active']);
            $table->index(['school_id', 'parent_id']);
        });

        $this->createTable('accounting_periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('financial_year_id')->constrained('financial_years')->cascadeOnDelete();
            $table->string('name', 100);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('open');
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['financial_year_id', 'name']);
            $table->index(['school_id', 'status', 'starts_on']);
        });

        $this->createTable('journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('financial_year_id')->constrained('financial_years')->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained('accounting_periods')->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('entry_number', 50);
            $table->date('entry_date');
            $table->string('description', 255);
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reversal_of_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'entry_number']);
            $table->unique(['financial_year_id', 'sequence']);
            $table->index(['school_id', 'entry_date', 'status']);
            $table->index(['school_id', 'reference_type', 'reference_id']);
        });

        $this->createTable('journal_entry_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->string('description', 255)->nullable();
            $table->unsignedBigInteger('debit_minor')->default(0);
            $table->unsignedBigInteger('credit_minor')->default(0);
            $table->timestamps();
            $table->index(['school_id', 'chart_of_account_id']);
            $table->index(['journal_entry_id', 'chart_of_account_id']);
        });

        $this->createTable('income_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chart_of_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->string('name', 100);
            $table->string('code', 30);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        $this->createTable('expense_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chart_of_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->string('name', 100);
            $table->string('code', 30);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        $this->createTable('expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('expense_category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('journal_entries')->nullOnDelete();
            $table->string('expense_number', 50);
            $table->string('vendor_name', 150)->nullable();
            $table->text('description');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3)->default('INR');
            $table->date('expense_date');
            $table->string('status', 20)->default('draft');
            $table->json('attachments')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'expense_number']);
            $table->index(['school_id', 'expense_date', 'status']);
        });

        $this->createTable('income_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('income_category_id')->constrained('income_categories')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('journal_entries')->nullOnDelete();
            $table->string('income_number', 50);
            $table->string('source', 150)->nullable();
            $table->text('description');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3)->default('INR');
            $table->date('income_date');
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'income_number']);
            $table->index(['school_id', 'income_date', 'status']);
        });

        $this->createTable('bank_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('bank_name', 150);
            $table->text('account_number');
            $table->char('currency', 3)->default('INR');
            $table->unsignedBigInteger('opening_balance_minor')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
            $table->index(['school_id', 'is_active']);
        });

        $this->createTable('bank_reconciliations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->cascadeOnDelete();
            $table->date('statement_starts_on');
            $table->date('statement_ends_on');
            $table->unsignedBigInteger('opening_balance_minor')->default(0);
            $table->unsignedBigInteger('closing_balance_minor')->default(0);
            $table->unsignedInteger('matched_count')->default(0);
            $table->unsignedBigInteger('unmatched_amount_minor')->default(0);
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['bank_account_id', 'statement_starts_on', 'statement_ends_on'], 'bank_recon_statement_unique');
            $table->index(['school_id', 'status', 'statement_ends_on']);
        });

        if (Schema::hasTable('bank_reconciliations') && ! Schema::hasIndex('bank_reconciliations', 'bank_recon_statement_unique')) {
            Schema::table('bank_reconciliations', function (Blueprint $table): void {
                $table->unique(['bank_account_id', 'statement_starts_on', 'statement_ends_on'], 'bank_recon_statement_unique');
            });
        }

        $this->createTable('bank_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->cascadeOnDelete();
            $table->foreignId('bank_reconciliation_id')->nullable()->constrained('bank_reconciliations')->nullOnDelete();
            $table->foreignId('journal_entry_line_id')->nullable()->constrained('journal_entry_lines')->nullOnDelete();
            $table->date('transaction_date');
            $table->string('external_id', 100)->nullable();
            $table->string('reference', 100)->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('amount_minor');
            $table->string('direction', 10);
            $table->string('status', 20)->default('unmatched');
            $table->string('source', 30)->default('statement');
            $table->json('raw_payload')->nullable();
            $table->timestamps();
            $table->unique(['bank_account_id', 'external_id']);
            $table->index(['school_id', 'transaction_date', 'status']);
        });

        $this->createTable('budgets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('financial_year_id')->constrained('financial_years')->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->nullable()->constrained('accounting_periods')->nullOnDelete();
            $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts')->cascadeOnDelete();
            $table->unsignedBigInteger('allocated_amount_minor');
            $table->unsignedBigInteger('spent_amount_minor')->default(0);
            $table->char('currency', 3)->default('INR');
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['financial_year_id', 'accounting_period_id', 'chart_of_account_id'], 'budget_period_account_unique');
            $table->index(['school_id', 'status']);
        });

        if (Schema::hasTable('budgets') && ! Schema::hasIndex('budgets', 'budget_period_account_unique')) {
            Schema::table('budgets', function (Blueprint $table): void {
                $table->unique(['financial_year_id', 'accounting_period_id', 'chart_of_account_id'], 'budget_period_account_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('bank_reconciliations');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('income_records');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('income_categories');
        Schema::dropIfExists('journal_entry_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('accounting_periods');
        Schema::dropIfExists('chart_of_accounts');
        Schema::dropIfExists('account_groups');
        Schema::dropIfExists('financial_years');
    }

    private function createTable(string $name, Closure $definition): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $definition);
        }
    }
};
