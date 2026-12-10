<?php

namespace App\View\Composers;

use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Support\SchoolWorkspace;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class SchoolAdminHeaderComposer
{
    public function __construct(private readonly SchoolWorkspace $workspace) {}

    public function compose(View $view): void
    {
        $data = $view->getData();
        $school = $data['school'] ?? $this->workspace->current();

        $branches = [];
        $academicYears = [];
        $schools = [];

        try {
            $user = Auth::user();
            $schoolQuery = School::query()->orderBy('name');
            if ($user?->role === 'super_admin') {
                $schoolQuery->withoutGlobalScope(TenantScope::class);
            } elseif ($user) {
                $schoolQuery->whereKey($user->school_id);
            }
            $schools = $schoolQuery->get(['id', 'name', 'logo_path'])->map(fn (School $record): array => [
                'id' => $record->id,
                'name' => $record->name,
                'logo_path' => $record->logo_path,
            ])->all();
        } catch (Throwable) {
            // The shell remains renderable while the database is unavailable.
        }

        if ($school instanceof School && $school->exists) {
            try {
                $branches = $school->branches()->orderBy('name')->get(['id', 'name'])->map(fn ($branch): array => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                ])->all();
                $academicYears = $school->academicYears()->orderByDesc('starts_on')->get(['id', 'name', 'is_current'])->map(fn ($year): array => [
                    'id' => $year->id,
                    'name' => $year->name,
                    'is_current' => (bool) $year->is_current,
                ])->all();
            } catch (Throwable) {
                // The shell remains renderable while the database is unavailable.
            }
        }

        $view->with('headerBranches', $branches);
        $view->with('headerAcademicYears', $academicYears);
        $view->with('headerSchools', $schools);
    }
}
