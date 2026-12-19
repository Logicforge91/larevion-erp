<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('fee_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('code', 50);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(['school_id', 'code']);
            $table->index(['school_id', 'branch_id', 'is_active']);
        });

        $this->createTable('fee_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('code', 50);
            $table->string('billing_cycle', 20)->default('one_time');
            $table->decimal('default_amount', 12, 2)->default(0);
            $table->boolean('is_optional')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(['school_id', 'code']);
            $table->index(['school_id', 'fee_category_id', 'is_active']);
        });

        $this->createTable('fee_structures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_class_id')->nullable()->constrained('academic_classes')->nullOnDelete();
            $table->string('name', 120);
            $table->string('code', 50);
            $table->string('billing_cycle', 20)->default('annual');
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'code']);
            $table->index(['school_id', 'academic_year_id', 'academic_class_id', 'status'], 'fee_structures_scope_status_index');
        });

        if (Schema::hasTable('fee_structures') && ! Schema::hasColumn('fee_structures', 'academic_class_id')) {
            Schema::table('fee_structures', function (Blueprint $table): void {
                $table->foreignId('academic_class_id')->nullable()->after('academic_year_id')->constrained('academic_classes')->nullOnDelete();
                $table->index(['school_id', 'academic_year_id', 'academic_class_id', 'status'], 'fee_structures_scope_status_index');
            });
        }

        $this->createTable('fee_structure_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_structure_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_type_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->decimal('amount', 12, 2)->default(0);
            $table->boolean('is_optional')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['fee_structure_id', 'fee_type_id']);
            $table->index(['school_id', 'fee_structure_id']);
        });

        $this->createTable('fee_installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_structure_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->date('due_date');
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('percentage', 5, 2)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['fee_structure_id', 'name']);
            $table->index(['school_id', 'due_date']);
        });

        $this->createTable('student_fee_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_structure_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('active')->index();
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('scholarship_amount', 12, 2)->default(0);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'fee_structure_id', 'academic_year_id'], 'sfa_student_structure_year_unique');
            $table->index(['school_id', 'branch_id', 'status']);
        });

        $this->createTable('fee_invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('fee_structure_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_fee_assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('fee_installment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 150);
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'fee_invoice_id']);
        });

        $this->createTable('fee_discounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('fee_invoice_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('discount_type', 20)->default('fixed');
            $table->decimal('value', 12, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'student_id', 'status']);
        });

        $this->createTable('scholarships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('eligibility_criteria')->nullable();
            $table->string('discount_type', 20)->default('fixed');
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->string('status', 20)->default('pending')->index();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'academic_year_id', 'student_id']);
        });

        $this->createTable('fee_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_invoice_id')->constrained()->cascadeOnDelete();
            $table->string('adjustment_type', 30);
            $table->decimal('amount', 12, 2);
            $table->text('reason');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'fee_invoice_id', 'status']);
        });

        $this->createTable('fee_penalties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_invoice_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->decimal('amount', 12, 2);
            $table->date('applied_on');
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('applied')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'applied_on']);
        });

        $this->createTable('fee_credit_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_invoice_id')->constrained()->cascadeOnDelete();
            $table->string('credit_note_number', 50);
            $table->decimal('amount', 12, 2);
            $table->text('reason');
            $table->string('status', 20)->default('issued')->index();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'credit_note_number']);
            $table->index(['school_id', 'fee_invoice_id']);
        });

        if (Schema::hasTable('fee_invoices')) {
            Schema::table('fee_invoices', function (Blueprint $table): void {
                if (! Schema::hasColumn('fee_invoices', 'fee_structure_id')) {
                    $table->foreignId('fee_structure_id')->nullable()->after('student_id')->constrained()->nullOnDelete();
                }
                if (! Schema::hasColumn('fee_invoices', 'idempotency_key')) {
                    $table->string('idempotency_key', 150)->nullable()->after('invoice_number');
                }
                if (! Schema::hasColumn('fee_invoices', 'student_fee_assignment_id')) {
                    $table->foreignId('student_fee_assignment_id')->nullable()->after('fee_structure_id')->constrained()->nullOnDelete();
                }
                if (! Schema::hasColumn('fee_invoices', 'academic_term_id')) {
                    $table->foreignId('academic_term_id')->nullable()->after('academic_year_id')->constrained()->nullOnDelete();
                }
                if (! Schema::hasColumn('fee_invoices', 'late_fee_amount')) {
                    $table->decimal('late_fee_amount', 12, 2)->default(0)->after('amount_paid');
                }
                if (! Schema::hasColumn('fee_invoices', 'advance_adjustment_amount')) {
                    $table->decimal('advance_adjustment_amount', 12, 2)->default(0)->after('late_fee_amount');
                }
                if (! Schema::hasColumn('fee_invoices', 'currency')) {
                    $table->string('currency', 3)->default('INR')->after('advance_adjustment_amount');
                }
                if (! Schema::hasColumn('fee_invoices', 'issued_at')) {
                    $table->timestamp('issued_at')->nullable()->after('status');
                }
                if (! Schema::hasColumn('fee_invoices', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('issued_at');
                }
                if (! Schema::hasColumn('fee_invoices', 'cancelled_by')) {
                    $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('fee_invoices', 'cancellation_reason')) {
                    $table->text('cancellation_reason')->nullable()->after('cancelled_by');
                }
                if (! Schema::hasIndex('fee_invoices', 'fee_invoices_status_due_index')) {
                    $table->index(['school_id', 'status', 'due_date'], 'fee_invoices_status_due_index');
                }
                if (! Schema::hasIndex('fee_invoices', 'fee_invoices_idempotency_unique')) {
                    $table->unique(['school_id', 'idempotency_key'], 'fee_invoices_idempotency_unique');
                }
            });

            DB::table('fee_invoices')->where('status', 'pending')->update(['status' => 'issued']);
            DB::table('fee_invoices')->where('status', 'partial')->update(['status' => 'partially_paid']);
        }
    }

    private function createTable(string $name, Closure $definition): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $definition);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fee_invoices')) {
            Schema::table('fee_invoices', function (Blueprint $table): void {
                foreach (['cancelled_by', 'student_fee_assignment_id', 'fee_structure_id', 'academic_term_id'] as $foreignColumn) {
                    if (Schema::hasColumn('fee_invoices', $foreignColumn)) {
                        $table->dropForeign([$foreignColumn]);
                    }
                }

                foreach (['fee_structure_id', 'student_fee_assignment_id', 'academic_term_id', 'late_fee_amount', 'advance_adjustment_amount', 'currency', 'issued_at', 'cancelled_at', 'cancelled_by', 'cancellation_reason'] as $column) {
                    if (Schema::hasColumn('fee_invoices', $column)) {
                        $table->dropColumn($column);
                    }
                }

                if (Schema::hasIndex('fee_invoices', 'fee_invoices_status_due_index')) {
                    $table->dropIndex('fee_invoices_status_due_index');
                }
                if (Schema::hasIndex('fee_invoices', 'fee_invoices_idempotency_unique')) {
                    $table->dropUnique('fee_invoices_idempotency_unique');
                }
                if (Schema::hasColumn('fee_invoices', 'idempotency_key')) {
                    $table->dropColumn('idempotency_key');
                }
            });
        }

        if (Schema::hasTable('fee_structures') && Schema::hasColumn('fee_structures', 'academic_class_id')) {
            Schema::table('fee_structures', function (Blueprint $table): void {
                if (Schema::hasIndex('fee_structures', 'fee_structures_scope_status_index')) {
                    $table->dropIndex('fee_structures_scope_status_index');
                }
                $table->dropForeign(['academic_class_id']);
                $table->dropColumn('academic_class_id');
            });
        }

        foreach (['fee_credit_notes', 'fee_penalties', 'fee_adjustments', 'scholarships', 'fee_discounts', 'fee_invoice_items', 'student_fee_assignments', 'fee_installments', 'fee_structure_items', 'fee_structures', 'fee_types', 'fee_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
