<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        $hasTenantId = Schema::hasColumn('audit_logs', 'tenant_id');
        $hasModule = Schema::hasColumn('audit_logs', 'module');
        $hasUserCreatedIndex = Schema::hasIndex('audit_logs', ['user_id', 'created_at']);
        $hasModuleCreatedIndex = Schema::hasIndex('audit_logs', ['module', 'created_at']);
        $hasTenantCreatedIndex = Schema::hasIndex('audit_logs', ['tenant_id', 'created_at']);
        $hasTenantForeignKey = Schema::hasForeignKey('audit_logs', ['tenant_id']);

        Schema::table('audit_logs', function (Blueprint $table) use (
            $hasTenantId,
            $hasModule,
            $hasUserCreatedIndex,
            $hasModuleCreatedIndex,
            $hasTenantCreatedIndex,
            $hasTenantForeignKey,
        ): void {
            if (! $hasTenantId) {
                $table->unsignedBigInteger('tenant_id')->nullable()->after('id');
            }
            if (! $hasModule) {
                $table->string('module', 50)->nullable()->after('user_id');
            }
            if (! $hasTenantForeignKey && Schema::hasTable('tenants')) {
                $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
            }
            if (! $hasUserCreatedIndex) {
                $table->index(['user_id', 'created_at']);
            }
            if (! $hasModuleCreatedIndex) {
                $table->index(['module', 'created_at']);
            }
            if (! $hasTenantCreatedIndex) {
                $table->index(['tenant_id', 'created_at']);
            }
        });

        $moduleForAction = static function (string $action): string {
            $parts = explode('.', strtolower($action));
            $subject = $parts[0] ?? 'system';
            if ($subject === 'platform') {
                $subject = $parts[1] ?? 'system';
            }

            return match ($subject) {
                'admission', 'admissions', 'admission_application' => 'admissions',
                'approval', 'approvals' => 'approvals',
                'academic', 'academics' => 'academics',
                'attendance' => 'attendance',
                'communication', 'communications' => 'communications',
                'event', 'events' => 'events',
                'examination', 'examinations' => 'examinations',
                'fee_invoice', 'fee_discount', 'fee_adjustment', 'finance', 'scholarship' => 'finance',
                'front_office' => 'front-office',
                'health' => 'health',
                'inventory' => 'inventory',
                'payroll' => 'payroll',
                'fee_payment', 'payment', 'payments', 'refund', 'reconciliation', 'subscription_payment' => 'payments',
                'role', 'roles' => 'roles',
                'school', 'school_document', 'branch' => 'schools',
                'subscription', 'subscriptions', 'subscription_invoice', 'subscription_plan', 'subscription_coupon', 'invoice', 'transaction' => 'subscriptions',
                'student' => 'students',
                'teacher' => 'teachers',
                'tenant', 'tenants' => 'tenants',
                'user', 'users' => 'users',
                'vendor' => 'vendors',
                'support_ticket' => 'support',
                'commission_rule', 'product_category' => 'marketplace',
                default => 'system',
            };
        };

        DB::table('audit_logs')->orderBy('id')->chunkById(500, function ($logs) use ($moduleForAction): void {
            foreach ($logs as $log) {
                $tenantId = $log->school_id
                    ? DB::table('schools')->where('id', $log->school_id)->value('tenant_id')
                    : null;
                DB::table('audit_logs')->where('id', $log->id)->update([
                    'tenant_id' => $tenantId,
                    'module' => $moduleForAction($log->action),
                ]);
            }
        });

    }

    public function down(): void
    {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        $hasTenantId = Schema::hasColumn('audit_logs', 'tenant_id');
        $hasModule = Schema::hasColumn('audit_logs', 'module');
        $hasTenantForeignKey = Schema::hasForeignKey('audit_logs', 'audit_logs_tenant_id_foreign');
        $hasUserCreatedIndex = Schema::hasIndex('audit_logs', 'audit_logs_user_id_created_at_index');
        $hasModuleCreatedIndex = Schema::hasIndex('audit_logs', 'audit_logs_module_created_at_index');
        $hasTenantCreatedIndex = Schema::hasIndex('audit_logs', 'audit_logs_tenant_id_created_at_index');

        Schema::table('audit_logs', function (Blueprint $table) use (
            $hasTenantId,
            $hasModule,
            $hasTenantForeignKey,
            $hasUserCreatedIndex,
            $hasModuleCreatedIndex,
            $hasTenantCreatedIndex,
        ): void {
            if ($hasTenantForeignKey) {
                $table->dropForeign('audit_logs_tenant_id_foreign');
            }
            if ($hasUserCreatedIndex) {
                $table->dropIndex('audit_logs_user_id_created_at_index');
            }
            if ($hasModuleCreatedIndex) {
                $table->dropIndex('audit_logs_module_created_at_index');
            }
            if ($hasTenantCreatedIndex) {
                $table->dropIndex('audit_logs_tenant_id_created_at_index');
            }

            $columns = array_values(array_filter([
                $hasTenantId ? 'tenant_id' : null,
                $hasModule ? 'module' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
