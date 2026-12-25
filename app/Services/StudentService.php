<?php

namespace App\Services;

use App\Models\AdmissionNumberSequence;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StudentService
{
    public function __construct(private readonly StudentEnrollmentService $enrollments, private readonly CustomFieldService $customFields) {}

    public function create(School $school, array $data, User $actor): Student
    {
        return DB::transaction(function () use ($school, $data, $actor): Student {
            $profile = $data['profile'] ?? null;
            $addresses = $data['addresses'] ?? [];
            $data = $this->withCustomFields($school, $data);
            unset($data['profile'], $data['addresses']);
            $data['admission_number'] = $this->nextAdmissionNumber($school);
            $student = $school->students()->create($data + ['status' => 'active']);
            if ($profile) {
                $student->profile()->create($profile + ['school_id' => $school->id]);
            }
            $this->saveAddresses($student, $school, $addresses);
            if ($student->class_name) {
                $this->enrollments->start($school, $student, $actor);
            }
            $student->statusHistory()->create(['school_id' => $school->id, 'changed_by' => $actor->id, 'to_status' => $student->status, 'reason' => 'Student registered.']);

            return $student->refresh()->load(['profile', 'guardians.guardian', 'enrollments']);
        });
    }

    public function update(School $school, Student $student, array $data, User $actor): Student
    {
        return DB::transaction(function () use ($school, $student, $data, $actor): Student {
            $student = $school->students()->lockForUpdate()->findOrFail($student->id);
            $profile = $data['profile'] ?? null;
            $addresses = $data['addresses'] ?? null;
            $data = $this->withCustomFields($school, $data, $student->metadata ?? []);
            unset($data['profile'], $data['addresses']);
            $placementKeys = ['branch_id', 'academic_year_id', 'class_name', 'section'];
            $placement = collect($data)->only($placementKeys)->all();
            $changed = collect($placement)->contains(fn ($value, string $key): bool => $value != $student->{$key});
            $oldStatus = $student->status;
            $student->update(collect($data)->except($placementKeys)->all());
            if ($profile !== null) {
                $student->profile()->updateOrCreate(['student_id' => $student->id], $profile + ['school_id' => $school->id]);
            }
            if ($addresses !== null) {
                $student->addresses()->delete();
                $this->saveAddresses($student, $school, $addresses);
            }
            if ($changed) {
                $this->enrollments->changePlacement($school, $student, $placement, $actor);
            }
            if ($oldStatus !== $student->status) {
                $student->statusHistory()->create(['school_id' => $school->id, 'changed_by' => $actor->id, 'from_status' => $oldStatus, 'to_status' => $student->status, 'reason' => 'Student status updated.']);
            }

            return $student->refresh()->load(['profile', 'guardians.guardian', 'enrollments']);
        });
    }

    public function archive(School $school, Student $student, User $actor, string $reason): Student
    {
        return DB::transaction(function () use ($school, $student, $actor, $reason): Student {
            $student = $school->students()->lockForUpdate()->findOrFail($student->id);
            abort_unless($student->status === 'active', 409, 'Only active students can be withdrawn.');
            $student->update(['status' => 'inactive']);
            $student->enrollments()->where('status', 'active')->update(['status' => 'withdrawn', 'ends_on' => today()]);
            $student->statusHistory()->create(['school_id' => $school->id, 'changed_by' => $actor->id, 'from_status' => 'active', 'to_status' => 'inactive', 'reason' => $reason]);

            return $student->refresh();
        });
    }

    private function nextAdmissionNumber(School $school): string
    {
        $year = (int) now()->format('Y');
        $sequence = AdmissionNumberSequence::query()->where('school_id', $school->id)->where('year', $year)->lockForUpdate()->first();
        if (! $sequence) {
            $sequence = AdmissionNumberSequence::query()->create(['school_id' => $school->id, 'year' => $year]);
        }
        $sequence->increment('last_student_number');
        $number = $sequence->fresh()->last_student_number;

        return 'STU-'.$year.'-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    private function saveAddresses(Student $student, School $school, array $addresses): void
    {
        foreach ($addresses as $address) {
            $student->addresses()->create($address + ['school_id' => $school->id]);
        }
    }

    /** @param array<string, mixed> $data */
    /** @param array<string, mixed> $existingMetadata */
    private function withCustomFields(School $school, array $data, array $existingMetadata = []): array
    {
        if (! array_key_exists('custom_fields', $data)) {
            return $data;
        }

        $values = [];
        foreach ($this->customFields->definitions($school, 'student') as $definition) {
            if (array_key_exists($definition->key, $data['custom_fields'])) {
                $values[$definition->key] = $this->customFields->inputValue($definition, $data['custom_fields'][$definition->key]);
            }
        }
        unset($data['custom_fields']);
        $data['metadata'] = [...$existingMetadata, ...($data['metadata'] ?? []), 'custom_fields' => [...($existingMetadata['custom_fields'] ?? []), ...$values]];

        return $data;
    }
}
