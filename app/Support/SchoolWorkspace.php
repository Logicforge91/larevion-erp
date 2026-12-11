<?php

namespace App\Support;

use App\Models\School;
use App\Models\Scopes\TenantScope;
use Closure;
use Illuminate\Support\Facades\Auth;
use Throwable;

final class SchoolWorkspace
{
    private bool $resolved = false;

    private ?School $cachedSchool = null;

    public function current(): School
    {
        if ($this->resolved) {
            return $this->cachedSchool;
        }

        $user = Auth::user();
        $school = $user?->school;
        $tenant = app(TenantContext::class)->get();

        $requestedSchoolId = request()->integer('school_id') ?: null;
        if ($requestedSchoolId) {
            $requestedSchool = School::withoutGlobalScope(TenantScope::class)
                ->with('tenant')
                ->whereKey($requestedSchoolId)
                ->when($user?->role !== 'super_admin', fn ($query) => $query->whereKey($user?->school_id))
                ->first();

            abort_unless($requestedSchool, 404, 'The requested school workspace could not be found.');

            $school = $requestedSchool;
            $tenant = $school->tenant;
            if ($tenant) {
                app(TenantContext::class)->set($tenant);
            }

            return $this->cache($school->loadCount($this->countsWithoutTenantScope()));
        }

        if (! $tenant && $user?->school_id) {
            $school = School::withoutGlobalScope(TenantScope::class)->with('tenant')->find($user->school_id);
            if ($school?->tenant && $user->tenantMemberships()->withoutGlobalScope(TenantScope::class)->where('tenant_id', $school->tenant_id)->where('status', 'active')->exists()) {
                $tenant = $school->tenant;
                app(TenantContext::class)->set($tenant);
            }
        }

        if ($tenant) {
            if (! $school || (int) $school->tenant_id !== (int) $tenant->getKey()) {
                $school = $tenant->schools()->first();
            }

            if ($school) {
                return $this->cache($school->loadCount($this->countsWithoutTenantScope()));
            }
        }

        if ($school) {
            return $this->cache($school->loadCount($this->countsWithoutTenantScope()));
        }

        try {
            $schoolQuery = School::query();
            if ($user?->role === 'super_admin') {
                $schoolQuery->withoutGlobalScope(TenantScope::class);
            }
            $school = $schoolQuery->first();

            if ($school) {
                return $this->cache($school->loadCount($this->countsWithoutTenantScope()));
            }
        } catch (Throwable) {
            // Public/demo routes remain renderable while the database is offline.
        }

        return $this->cache(new School([
            'name' => 'School workspace',
            'branches_count' => 0,
            'students_count' => 0,
            'staff_count' => 0,
        ]));
    }

    private function cache(School $school): School
    {
        $this->resolved = true;
        $this->cachedSchool = $school;

        return $school;
    }

    /** @return array<string, Closure> */
    private function countsWithoutTenantScope(): array
    {
        return [
            'branches' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            'students' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
        ];
    }
}
