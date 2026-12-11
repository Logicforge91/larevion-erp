<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use Illuminate\View\View;
use Throwable;

class SchoolManagementController extends Controller
{
    public function index(): View
    {
        $schools = [];
        $branchOptions = [];

        try {
            $schools = School::withoutGlobalScope(TenantScope::class)
                ->with(['branches' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)->select(['id', 'school_id', 'name'])])
                ->withCount(['students' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])
                ->latest('id')
                ->get()
                ->map(fn (School $school): array => [
                    'id' => $school->id,
                    'name' => $school->name,
                    'branch' => $school->branches->pluck('name')->join(', ') ?: '—',
                    'students' => number_format((int) $school->students_count),
                    'plan' => '—',
                    'status' => $school->status ?: 'inactive',
                    'updated' => optional($school->updated_at)->format('d M Y, H:i') ?: '—',
                ])
                ->values()
                ->all();
            $branchOptions = Branch::withoutGlobalScope(TenantScope::class)->orderBy('name')->pluck('name')->all();
        } catch (Throwable) {
            // The directory renders an empty state until the database is available.
        }

        $statusLabels = [
            'active' => 'Active',
            'pending' => 'Pending',
            'inactive' => 'Inactive',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'suspended' => 'Suspended',
        ];
        $schoolCount = count($schools);
        $branchCount = count($branchOptions);
        $recordLabel = $schoolCount === 1 ? 'record' : 'records';
        $schoolLabel = $schoolCount === 1 ? 'school' : 'schools';
        $branchLabel = $branchCount === 1 ? 'branch' : 'branches';

        return view('schools.index', compact(
            'schools',
            'statusLabels',
            'branchOptions',
            'schoolCount',
            'branchCount',
            'recordLabel',
            'schoolLabel',
            'branchLabel',
        ));
    }
}
