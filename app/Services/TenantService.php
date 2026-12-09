<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantService
{
    public function update(Tenant $tenant, array $attributes): Tenant
    {
        $tenant->fill($attributes)->save();

        return $tenant->refresh();
    }

    public function changeStatus(Tenant $tenant, string $status): Tenant
    {
        abort_if($tenant->status === 'terminated' && $status !== 'terminated', 409);
        $tenant->forceFill(['status' => $status, 'suspension_reason' => null, 'terminated_at' => $status === 'terminated' ? now() : null])->save();

        return $tenant->refresh();
    }

    public function export(Tenant $tenant): StreamedResponse
    {
        $schoolIds = $tenant->schools()->pluck('id');
        $schoolTables = ['branches', 'academic_years', 'academic_terms', 'academic_classes', 'academic_sections', 'subjects', 'subject_allocations', 'students', 'admission_applications', 'admission_enquiries', 'attendance_records', 'attendance_sessions', 'student_attendance', 'employee_attendance', 'attendance_corrections', 'attendance_policies', 'leave_applications', 'attendance_notification_logs', 'fee_invoices', 'fee_transactions', 'school_settings', 'audit_logs', 'marketplace_orders'];

        return response()->streamDownload(function () use ($schoolIds, $schoolTables, $tenant): void {
            $data = [];
            foreach ($schoolTables as $table) {
                if (Schema::hasTable($table)) {
                    $data[$table] = DB::table($table)->whereIn('school_id', $schoolIds)->get();
                }
            }
            $output = fopen('php://output', 'w');
            fwrite($output, json_encode([
                'tenant' => $tenant->only(['id', 'name', 'slug', 'status']),
                'schools' => DB::table('schools')->whereIn('id', $schoolIds)->get(),
                'data' => $data,
            ], JSON_THROW_ON_ERROR));
            fclose($output);
        }, $tenant->slug.'-export.json');
    }

    public function forgetCache(Tenant $tenant, string $key): void
    {
        Cache::forget('tenant:'.$tenant->getKey().':'.$key);
    }

    public function storagePath(Tenant $tenant, string $path = ''): string
    {
        return 'tenants/'.$tenant->getKey().'/'.ltrim($path, '/');
    }
}
