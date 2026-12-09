<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classrooms', function (Blueprint $table): void {
            if (! Schema::hasColumn('classrooms', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('school_id')->constrained('branches')->nullOnDelete();
            }
        });

        Schema::table('periods', function (Blueprint $table): void {
            if (! Schema::hasColumn('periods', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('school_id')->constrained('branches')->nullOnDelete();
            }
        });

        Schema::table('timetable_templates', function (Blueprint $table): void {
            if (! Schema::hasColumn('timetable_templates', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('school_id')->constrained('branches')->nullOnDelete();
            }
            if (! Schema::hasColumn('timetable_templates', 'academic_year_id')) {
                $table->foreignId('academic_year_id')->nullable()->after('branch_id')->constrained('academic_years')->nullOnDelete();
            }
            if (! Schema::hasColumn('timetable_templates', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
            if (! Schema::hasColumn('timetable_templates', 'status')) {
                $table->string('status', 20)->default('draft')->after('configuration');
            }
            if (! Schema::hasColumn('timetable_templates', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasIndex('timetable_templates', 'timetable_templates_scope_index')) {
                $table->index(['school_id', 'branch_id', 'academic_year_id', 'status'], 'timetable_templates_scope_index');
            }
        });

        Schema::table('timetables', function (Blueprint $table): void {
            if (! Schema::hasColumn('timetables', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('school_id')->constrained('branches')->nullOnDelete();
            }
            if (! Schema::hasColumn('timetables', 'timetable_template_id')) {
                $table->foreignId('timetable_template_id')->nullable()->after('academic_year_id')->constrained('timetable_templates')->nullOnDelete();
            }
            if (! Schema::hasColumn('timetables', 'effective_from')) {
                $table->date('effective_from')->nullable()->after('published_at');
            }
            if (! Schema::hasColumn('timetables', 'effective_to')) {
                $table->date('effective_to')->nullable()->after('effective_from');
            }
            if (! Schema::hasColumn('timetables', 'metadata')) {
                $table->json('metadata')->nullable()->after('effective_to');
            }
            if (! Schema::hasColumn('timetables', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('metadata')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('timetables', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasIndex('timetables', 'timetables_scope_index')) {
                $table->index(['school_id', 'branch_id', 'academic_year_id', 'status'], 'timetables_scope_index');
            }
        });

        Schema::table('timetable_entries', function (Blueprint $table): void {
            if (! Schema::hasColumn('timetable_entries', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('school_id')->constrained('branches')->nullOnDelete();
            }
            if (! Schema::hasColumn('timetable_entries', 'entry_type')) {
                $table->string('entry_type', 20)->default('lesson')->after('day_of_week');
            }
            if (! Schema::hasColumn('timetable_entries', 'notes')) {
                $table->text('notes')->nullable()->after('entry_type');
            }
            if (! Schema::hasIndex('timetable_entries', 'timetable_entries_branch_slot_index')) {
                $table->index(['school_id', 'branch_id', 'day_of_week', 'period_id'], 'timetable_entries_branch_slot_index');
            }
        });

        Schema::table('teacher_availability', function (Blueprint $table): void {
            if (! Schema::hasColumn('teacher_availability', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('school_id')->constrained('branches')->nullOnDelete();
            }
            if (! Schema::hasIndex('teacher_availability', 'teacher_availability_branch_scope_index')) {
                $table->index(['school_id', 'branch_id', 'teacher_id', 'day_of_week'], 'teacher_availability_branch_scope_index');
            }
        });

        Schema::table('teacher_substitutions', function (Blueprint $table): void {
            if (! Schema::hasColumn('teacher_substitutions', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('school_id')->constrained('branches')->nullOnDelete();
            }
            if (! Schema::hasColumn('teacher_substitutions', 'status')) {
                $table->string('status', 20)->default('assigned')->after('reason');
            }
            if (! Schema::hasColumn('teacher_substitutions', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('assigned_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('teacher_substitutions', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (! Schema::hasColumn('teacher_substitutions', 'notes')) {
                $table->text('notes')->nullable()->after('approved_at');
            }
            if (! Schema::hasIndex('teacher_substitutions', 'teacher_substitutions_scope_index')) {
                $table->index(['school_id', 'branch_id', 'substitution_date'], 'teacher_substitutions_scope_index');
            }
        });

        Schema::table('timetable_versions', function (Blueprint $table): void {
            if (! Schema::hasColumn('timetable_versions', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('school_id')->constrained('branches')->nullOnDelete();
            }
            if (! Schema::hasColumn('timetable_versions', 'change_summary')) {
                $table->text('change_summary')->nullable()->after('snapshot');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('timetable_versions')) {
            Schema::table('timetable_versions', function (Blueprint $table): void {
                if (Schema::hasForeignKey('timetable_versions', 'timetable_versions_branch_id_foreign')) {
                    $table->dropForeign('timetable_versions_branch_id_foreign');
                }

                $columns = array_values(array_filter(
                    ['branch_id', 'change_summary'],
                    fn (string $column): bool => Schema::hasColumn('timetable_versions', $column),
                ));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('teacher_substitutions')) {
            Schema::table('teacher_substitutions', function (Blueprint $table): void {
                $hasScopeIndex = Schema::hasIndex('teacher_substitutions', 'teacher_substitutions_scope_index');
                $hasSchoolIndex = Schema::hasIndex('teacher_substitutions', ['school_id']);

                if ($hasScopeIndex && ! $hasSchoolIndex) {
                    // The original school foreign key may be using the new composite index.
                    // Keep a single-column index in place before removing that composite index.
                    $table->index('school_id', 'teacher_substitutions_school_index');
                }
                if ($hasScopeIndex) {
                    $table->dropIndex('teacher_substitutions_scope_index');
                }
                if (Schema::hasForeignKey('teacher_substitutions', 'teacher_substitutions_branch_id_foreign')) {
                    $table->dropForeign('teacher_substitutions_branch_id_foreign');
                }
                if (Schema::hasForeignKey('teacher_substitutions', 'teacher_substitutions_approved_by_foreign')) {
                    $table->dropForeign('teacher_substitutions_approved_by_foreign');
                }

                $columns = array_values(array_filter(
                    ['branch_id', 'status', 'approved_by', 'approved_at', 'notes'],
                    fn (string $column): bool => Schema::hasColumn('teacher_substitutions', $column),
                ));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        Schema::table('teacher_availability', function (Blueprint $table): void {
            $table->dropIndex('teacher_availability_branch_scope_index');
            $table->dropForeign(['branch_id']);
            $table->dropColumn('branch_id');
        });

        Schema::table('timetable_entries', function (Blueprint $table): void {
            $table->dropIndex('timetable_entries_branch_slot_index');
            $table->dropForeign(['branch_id']);
            $table->dropColumn(['branch_id', 'entry_type', 'notes']);
        });

        Schema::table('timetables', function (Blueprint $table): void {
            $table->dropIndex('timetables_scope_index');
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['timetable_template_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropColumn(['branch_id', 'timetable_template_id', 'effective_from', 'effective_to', 'metadata', 'created_by', 'updated_by']);
        });

        Schema::table('timetable_templates', function (Blueprint $table): void {
            if (! Schema::hasIndex('timetable_templates', 'timetable_templates_school_index')) {
                $table->index('school_id', 'timetable_templates_school_index');
            }
            $table->dropIndex('timetable_templates_scope_index');
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['academic_year_id']);
            $table->dropForeign(['created_by']);
            $table->dropColumn(['branch_id', 'academic_year_id', 'description', 'status', 'created_by']);
        });

        Schema::table('periods', function (Blueprint $table): void {
            $table->dropForeign(['branch_id']);
            $table->dropColumn('branch_id');
        });

        Schema::table('classrooms', function (Blueprint $table): void {
            $table->dropForeign(['branch_id']);
            $table->dropColumn('branch_id');
        });
    }
};
