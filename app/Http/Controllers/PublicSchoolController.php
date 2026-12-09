<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Support\SchoolWorkspace;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PublicSchoolController extends Controller
{
    public function __construct(private readonly SchoolWorkspace $workspace)
    {
    }

    public function index(Request $request, ?string $slug = null): View
    {
        $school = $this->school($slug);
        $branches = collect();
        $academicYear = null;

        try {
            if ($school->exists) {
                $branches = $school->branches()->where('is_active', true)->orderBy('name')->get();
                $academicYear = $school->academicYears()->where('is_current', true)->first();
            }
        } catch (Throwable) {
            // The public website remains renderable while the database is unavailable.
        }

        return view('public-school.index', [
            'school' => $school,
            'branches' => $branches,
            'academicYear' => $academicYear,
            'schoolSlug' => $slug ?: $school->slug,
            'contactEmail' => $school->email,
            'contactPhone' => $school->phone,
        ]);
    }

    private function school(?string $slug): School
    {
        if ($slug) {
            try {
                $school = School::query()->where('slug', $slug)->first();

                if ($school) {
                    return $school->loadCount(['branches', 'students']);
                }
            } catch (Throwable) {
                // Fall back to the workspace selected by the application.
            }
        }

        return $this->workspace->current();
    }
}
