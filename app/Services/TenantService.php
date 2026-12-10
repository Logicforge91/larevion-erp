<?php

namespace App\Services;

use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Support\TenantContext;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantService
{
    public function update(Tenant $tenant, array $attributes): Tenant
    {
        $updatedTenant = DB::transaction(function () use ($tenant, $attributes): Tenant {
            $tenant->fill(Arr::only($attributes, ['name', 'limits']))->save();

            foreach ($attributes['features'] ?? [] as $feature) {
                $tenant->features()->withoutGlobalScope(TenantScope::class)->updateOrCreate(
                    ['feature' => $feature['feature']],
                    ['enabled' => (bool) $feature['enabled']],
                );
            }

            foreach ($attributes['domains'] ?? [] as $domain) {
                $domain = strtolower(rtrim(trim($domain), '.'));
                abort_if(TenantDomain::withoutGlobalScope(TenantScope::class)->where('domain', $domain)->where('tenant_id', '!=', $tenant->id)->exists(), 422, 'This domain is already assigned to another tenant.');
                $domainRecord = $tenant->domains()->withoutGlobalScope(TenantScope::class)->firstOrCreate(
                    ['domain' => $domain],
                    ['is_primary' => ! $tenant->domains()->withoutGlobalScope(TenantScope::class)->exists(), 'verified_at' => null],
                );
                if ($domainRecord->wasRecentlyCreated) {
                    $domainRecord->forceFill(['verification_token' => Str::random(48)])->save();
                }
            }

            return $tenant->refresh();
        });
        if (($attributes['features'] ?? []) !== []) {
            $this->forgetCache($tenant, 'features');
        }
        if (($attributes['domains'] ?? []) !== []) {
            $this->forgetCache($tenant, 'domains');
        }

        return $updatedTenant;
    }

    public function verifyDomain(Tenant $tenant, int $domainId): TenantDomain
    {
        $domain = $tenant->domains()->withoutGlobalScope(TenantScope::class)->findOrFail($domainId);
        if ($domain->verified_at) {
            return $domain;
        }

        abort_unless($domain->verification_token, 409, 'Create a new verification challenge before verifying this domain.');
        $records = @dns_get_record('_larevion-verification.'.$domain->domain, DNS_TXT);
        $isVerified = collect($records ?: [])->contains(fn (array $record): bool => isset($record['txt']) && hash_equals($domain->verification_token, (string) $record['txt']));
        abort_unless($isVerified, 422, 'The domain verification TXT record was not found.');

        $domain->forceFill(['verified_at' => now(), 'verification_token' => null])->save();
        $this->forgetCache($tenant, 'domains');

        return $domain->refresh();
    }

    public function changeStatus(Tenant $tenant, string $status, ?string $reason = null): Tenant
    {
        abort_if($tenant->status === 'terminated' && $status !== 'terminated', 409);
        $tenant->forceFill([
            'status' => $status,
            'suspension_reason' => $status === 'suspended' ? $reason : null,
            'terminated_at' => $status === 'terminated' ? ($tenant->terminated_at ?? now()) : null,
        ])->save();
        $this->forgetCache($tenant, 'status');

        return $tenant->refresh();
    }

    public function export(Tenant $tenant): StreamedResponse
    {
        $schoolIds = DB::table('schools')->where('tenant_id', $tenant->id)->select('id');
        $schoolTables = [
            'users', 'departments', 'school_contacts', 'school_documents', 'school_approvals', 'school_branding', 'branches', 'academic_years', 'academic_terms', 'academic_classes', 'academic_sections', 'subjects', 'subject_allocations',
            'students', 'admission_applications', 'admission_enquiries', 'attendance_records', 'attendance_sessions', 'student_attendance',
            'employee_attendance', 'attendance_corrections', 'attendance_policies', 'leave_applications', 'attendance_notification_logs',
            'fee_categories', 'fee_types', 'fee_structures', 'fee_structure_items', 'fee_installments', 'student_fee_assignments',
            'fee_invoices', 'fee_invoice_items', 'fee_transactions', 'fee_discounts', 'scholarships', 'fee_adjustments', 'fee_penalties',
            'fee_credit_notes', 'payment_gateway_accounts', 'payments', 'payment_attempts', 'payment_transactions', 'payment_allocations',
            'payment_webhook_events', 'payment_receipts', 'refund_requests', 'refunds', 'payment_reconciliations', 'financial_years', 'account_groups',
            'chart_of_accounts', 'accounting_periods', 'journal_entries', 'journal_entry_lines', 'income_categories', 'expense_categories', 'expenses',
            'income_records', 'bank_accounts', 'bank_reconciliations', 'bank_transactions', 'budgets', 'school_settings', 'audit_logs', 'marketplace_orders',
        ];

        $availableTables = array_values(array_filter($schoolTables, fn (string $table): bool => Schema::hasTable($table)));

        return response()->streamDownload(function () use ($schoolIds, $availableTables, $tenant): void {
            $output = fopen('php://output', 'w');
            fwrite($output, '{"tenant":'.json_encode($tenant->only(['id', 'name', 'slug', 'status']), JSON_THROW_ON_ERROR).',"schools":');
            $this->writeRows($output, DB::table('schools')->whereIn('id', $schoolIds)->orderBy('id')->cursor());
            fwrite($output, ',"tenant_data":{');
            foreach (['tenant_domains', 'tenant_memberships', 'tenant_settings', 'tenant_features', 'tenant_usage'] as $index => $table) {
                if ($index > 0) {
                    fwrite($output, ',');
                }
                fwrite($output, json_encode(str_replace('tenant_', '', $table), JSON_THROW_ON_ERROR).':');
                $this->writeRows($output, DB::table($table)->where('tenant_id', $tenant->id)->orderBy('id')->cursor());
            }
            fwrite($output, '},"data":{');
            foreach ($availableTables as $index => $table) {
                if ($index > 0) {
                    fwrite($output, ',');
                }
                fwrite($output, json_encode($table, JSON_THROW_ON_ERROR).':');
                $this->writeRows($output, DB::table($table)->whereIn('school_id', $schoolIds)->cursor());
            }
            fwrite($output, '}}');
            fclose($output);
        }, $tenant->slug.'-export.json');
    }

    /** @param resource $output */
    private function writeRows(mixed $output, iterable $rows): void
    {
        fwrite($output, '[');
        $first = true;
        foreach ($rows as $row) {
            if (! $first) {
                fwrite($output, ',');
            }
            fwrite($output, json_encode($row, JSON_THROW_ON_ERROR));
            $first = false;
        }
        fwrite($output, ']');
    }

    public function forgetCache(Tenant $tenant, string $key): void
    {
        Cache::forget($this->cacheKey($tenant, $key));
    }

    public function cacheKey(Tenant $tenant, string $key): string
    {
        return 'tenant:'.$tenant->getKey().':'.$key;
    }

    public function storagePath(Tenant $tenant, string $path = ''): string
    {
        return 'tenants/'.$tenant->getKey().'/'.ltrim($path, '/');
    }

    public function storagePathForSchool(School $school, string $path = ''): string
    {
        abort_unless($school->tenant_id, 409, 'The school is not assigned to a tenant workspace.');
        $contextTenantId = app(TenantContext::class)->id();
        abort_unless(! $contextTenantId || (int) $contextTenantId === (int) $school->tenant_id, 403, 'The school is outside the active tenant workspace.');

        return 'tenants/'.$school->tenant_id.'/schools/'.$school->getKey().'/'.ltrim($path, '/');
    }
}
