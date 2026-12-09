<?php

namespace App\Support;

use App\Models\School;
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

        if ($tenant) {
            if (! $school || (int) $school->tenant_id !== (int) $tenant->getKey()) {
                $school = $tenant->schools()->first();
            }

            if ($school) {
                return $this->cache($school->loadCount(['branches', 'students']));
            }
        }

        if ($school) {
            return $this->cache($school->loadCount(['branches', 'students']));
        }

        try {
            $school = School::query()->first();

            if ($school) {
                return $this->cache($school->loadCount(['branches', 'students']));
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
}
