<?php

namespace App\Services\SchoolAdmin;

use App\Models\AttendancePolicy;
use App\Models\GradingSystem;
use App\Models\School;
use Illuminate\Support\Facades\DB;

class SchoolConfigurationService
{
    /** @var array<int, string> */
    public const CURRICULUMS = ['CBSE', 'State Board', 'ICSE'];

    /**
     * Persist institution-wide settings that are shared by dependent modules.
     *
     * @param  array{school?: array<string, mixed>, academic?: array<string, mixed>}  $configuration
     */
    public function update(School $school, array $configuration): void
    {
        DB::transaction(function () use ($school, $configuration): void {
            $schoolData = $configuration['school'] ?? [];
            $academicData = $configuration['academic'] ?? [];
            $settings = [];

            if ($schoolData !== []) {
                if (isset($schoolData['currency'])) {
                    $schoolData['currency'] = strtoupper((string) $schoolData['currency']);
                }

                $school->update($schoolData);
                $settings = array_merge($settings, $this->profileSettings($schoolData));
            }

            if (array_key_exists('current_year_id', $academicData)) {
                $year = $school->academicYears()->lockForUpdate()->findOrFail($academicData['current_year_id']);
                abort_if($year->status === 'closed', 409, 'A closed academic year cannot be selected as current.');
                $school->academicYears()->whereKeyNot($year->getKey())->update(['is_current' => false]);
                $year->update(['is_current' => true]);
                $settings[] = ['key' => 'academic.current_year_id', 'value' => $year->getKey()];
            }

            foreach ([
                'curriculum' => 'academic.curriculum',
                'grading' => 'academic.grading',
                'promotion' => 'academic.promotion',
                'school_start_time' => 'academic.school_start_time',
                'school_end_time' => 'academic.school_end_time',
            ] as $field => $key) {
                if (array_key_exists($field, $academicData)) {
                    $settings[] = ['key' => $key, 'value' => $academicData[$field]];
                }
            }

            if (array_key_exists('grading_system_id', $academicData)) {
                $gradingSystem = $school->gradingSystems()->findOrFail($academicData['grading_system_id']);
                GradingSystem::query()->where('school_id', $school->getKey())->update(['is_default' => false]);
                $gradingSystem->update(['is_default' => true]);
                $settings[] = ['key' => 'academic.grading_system_id', 'value' => $gradingSystem->getKey()];
            }

            if (array_key_exists('working_days', $academicData) || array_key_exists('school_start_time', $academicData) || array_key_exists('school_end_time', $academicData)) {
                $policyData = ['tenant_id' => $school->tenant_id];
                $workingDays = null;
                if (array_key_exists('working_days', $academicData)) {
                    $workingDays = collect($academicData['working_days'])->map(fn (int $day): int => $day)->unique()->sort()->values()->all();
                    $policyData['working_days'] = $workingDays;
                }
                if (array_key_exists('school_start_time', $academicData)) {
                    $policyData['late_after'] = $academicData['school_start_time'];
                }
                if (array_key_exists('school_end_time', $academicData)) {
                    $policyData['early_before'] = $academicData['school_end_time'];
                }
                AttendancePolicy::query()->updateOrCreate(
                    ['school_id' => $school->getKey()],
                    $policyData,
                );
                if ($workingDays !== null) {
                    $settings[] = ['key' => 'academic.working_days', 'value' => $workingDays];
                }
            }

            if ($settings !== []) {
                app(SettingsService::class)->update($school, $settings);
            }
        });
    }

    /**
     * Return the complete configuration snapshot used by setup clients.
     *
     * @return array<string, mixed>
     */
    public function snapshot(School $school): array
    {
        $settings = app(SettingsService::class)->all($school);
        $policy = AttendancePolicy::query()->where('school_id', $school->getKey())->first();
        $currentYearId = $settings['academic.current_year_id'] ?? null;
        $currentYear = $currentYearId
            ? $school->academicYears()->whereKey($currentYearId)->first()
            : $school->academicYears()->where('is_current', true)->first();

        return [
            'school' => $school->only(['id', 'name', 'slug', 'address', 'phone', 'email', 'timezone', 'currency', 'status']),
            'academic' => [
                'current_year_id' => $currentYear?->getKey(),
                'current_year' => $currentYear?->load('terms'),
                'curriculum' => $settings['academic.curriculum'] ?? null,
                'grading' => $settings['academic.grading'] ?? null,
                'grading_system_id' => $settings['academic.grading_system_id'] ?? $school->gradingSystems()->where('is_default', true)->value('id'),
                'working_days' => $policy?->working_days ?? $settings['academic.working_days'] ?? [1, 2, 3, 4, 5],
                'school_start_time' => $settings['academic.school_start_time'] ?? (filled($policy?->late_after) ? substr((string) $policy->late_after, 0, 5) : null),
                'school_end_time' => $settings['academic.school_end_time'] ?? (filled($policy?->early_before) ? substr((string) $policy->early_before, 0, 5) : null),
            ],
            'branches' => $school->branches()->where('is_active', true)->orderBy('name')->get(),
            'academic_years' => $school->academicYears()->with('terms')->orderByDesc('starts_on')->get(),
            'classes' => $school->academicClasses()->with('sections')->orderBy('name')->get(),
            'subjects' => $school->subjects()->where('is_active', true)->orderBy('name')->get(),
            'fee_structures' => $school->feeStructures()->with(['items', 'installments'])->orderBy('name')->get(),
            'grading_systems' => $school->gradingSystems()->with('gradeRanges')->orderByDesc('is_default')->orderBy('name')->get(),
        ];
    }

    /**
     * @param  array<string, mixed>  $schoolData
     * @return array<int, array{key: string, value: mixed}>
     */
    private function profileSettings(array $schoolData): array
    {
        $keys = [
            'name' => 'profile.name',
            'address' => 'profile.address',
            'phone' => 'profile.phone',
            'email' => 'profile.email',
            'timezone' => 'general.timezone',
            'currency' => 'general.currency',
        ];

        return collect($keys)
            ->filter(fn (string $key, string $field): bool => array_key_exists($field, $schoolData))
            ->map(fn (string $key, string $field): array => ['key' => $key, 'value' => $schoolData[$field]])
            ->values()
            ->all();
    }
}
