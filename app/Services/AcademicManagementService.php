<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\School;
use Illuminate\Support\Facades\DB;

class AcademicManagementService
{
    public function createYear(School $school, array $data): AcademicYear
    {
        return DB::transaction(function () use ($school, $data): AcademicYear {
            $school->newQuery()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
            if ($data['is_current'] ?? false) {
                $school->academicYears()->update(['is_current' => false]);
            }

            return $school->academicYears()->create($data + ['status' => 'open']);
        });
    }

    public function activateYear(School $school, AcademicYear $year): AcademicYear
    {
        return DB::transaction(function () use ($school, $year): AcademicYear {
            $school->newQuery()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
            $year = $school->academicYears()->lockForUpdate()->findOrFail($year->getKey());
            abort_unless($year->status !== 'closed', 409, 'A closed academic year cannot be activated.');
            $school->academicYears()->whereKeyNot($year->getKey())->update(['is_current' => false]);
            $year->forceFill(['is_current' => true])->save();

            return $year->refresh();
        });
    }

    public function closeYear(School $school, AcademicYear $year): AcademicYear
    {
        return DB::transaction(function () use ($school, $year): AcademicYear {
            $school->newQuery()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
            $year = $school->academicYears()->lockForUpdate()->findOrFail($year->getKey());
            if ($year->status !== 'closed') {
                $hasFutureTerms = $year->terms()->whereDate('ends_on', '>=', today())->exists();
                abort_if($hasFutureTerms, 409, 'An academic year with current or future terms cannot be closed.');
                $year->forceFill(['status' => 'closed', 'is_current' => false, 'closed_at' => now()])->save();
            }

            return $year->refresh();
        });
    }

    public function assertYearOpen(School $school, ?int $yearId): void
    {
        if (! $yearId) {
            return;
        }
        $year = $school->academicYears()->findOrFail($yearId);
        abort_unless($year->status !== 'closed', 409, 'The academic year is closed.');
    }
}
