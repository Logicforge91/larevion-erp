<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\Branch;
use Illuminate\View\View;
use Throwable;

class SchoolManagementController extends Controller
{
    public function index(): View
    {
        $schools = [];
        $branchOptions = [];

        try {
            $schools = School::query()
                ->with('branches:id,school_id,name')
                ->withCount('students')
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
            $branchOptions = Branch::query()->orderBy('name')->pluck('name')->all();
        } catch (Throwable) {
            // The directory renders an empty state until the database is available.
        }

        $statusLabels = ['active' => 'Active', 'pending' => 'Pending', 'inactive' => 'Inactive', 'approved' => 'Approved'];

        return view('schools.index', compact('schools', 'statusLabels', 'branchOptions'));
    }
}
