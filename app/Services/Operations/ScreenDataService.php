<?php

namespace App\Services\Operations;

use App\Models\BookCopy;
use App\Models\BookLoan;
use App\Models\Certificate;
use App\Models\DocumentTemplate;
use App\Models\HostelRoom;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\CertificateService;
use Throwable;

/**
 * Loads the module-specific reference data that the operations index screen
 * passes to its view. Kept separate from OperationsController so each module's
 * data-loading logic is isolated, testable, and reusable.
 */
class ScreenDataService
{
    /**
     * @return array<string, mixed>
     */
    public function data(string $module, string $screen, School $school): array
    {
        return match (true) {
            $module === 'library' && $screen === 'issue' => $this->libraryIssueData($school),
            $module === 'hostel' && $screen === 'allocation' => $this->hostelAllocationData($school),
            $module === 'health' && $screen === 'student-profile' => $this->healthStudentProfileData($school),
            in_array($module, ['certificates', 'id-cards'], true) => $this->certificateScreenData($school, $module, $screen),
            default => [],
        };
    }

    /**
     * Load only the reference data used by the library issue form.
     *
     * @return array<string, mixed>
     */
    private function libraryIssueData(School $school): array
    {
        if (! $school->exists) {
            return $this->emptyLibraryData();
        }

        try {
            return $this->emptyLibraryData() + [
                'libraryCopies' => BookCopy::query()
                    ->where('school_id', $school->getKey())
                    ->with('book')
                    ->orderBy('accession_number')
                    ->limit(200)
                    ->get(),
                'libraryBorrowers' => $this->libraryBorrowers($school),
            ];
        } catch (Throwable) {
            return $this->emptyLibraryData();
        }
    }

    /**
     * Load only the reference data used by the hostel allocation form.
     *
     * @return array<string, mixed>
     */
    private function hostelAllocationData(School $school): array
    {
        if (! $school->exists) {
            return $this->emptyHostelData();
        }

        try {
            return $this->emptyHostelData() + [
                'hostelRooms' => HostelRoom::query()
                    ->where('school_id', $school->getKey())
                    ->with('hostel')
                    ->orderBy('room_number')
                    ->limit(300)
                    ->get(),
                'hostelStudents' => Student::query()
                    ->where('school_id', $school->getKey())
                    ->orderBy('first_name')
                    ->limit(300)
                    ->get(),
            ];
        } catch (Throwable) {
            return $this->emptyHostelData();
        }
    }

    /**
     * Load only the student list used by the health profile form.
     *
     * @return array<string, mixed>
     */
    private function healthStudentProfileData(School $school): array
    {
        if (! $school->exists) {
            return $this->emptyHealthData();
        }

        try {
            return $this->emptyHealthData() + [
                'healthStudents' => Student::query()
                    ->where('school_id', $school->getKey())
                    ->orderBy('first_name')
                    ->limit(300)
                    ->get(),
            ];
        } catch (Throwable) {
            return $this->emptyHealthData();
        }
    }

    /**
     * Load only the records needed by the selected certificate or ID card screen.
     *
     * @return array<string, mixed>
     */
    private function certificateScreenData(School $school, string $module, string $screen): array
    {
        $empty = [
            'certTemplates' => collect(),
            'certificates' => collect(),
            'certStudents' => collect(),
            'certificateTypes' => CertificateService::TYPES,
            'activeTemplates' => collect(),
            'idCardTemplates' => collect(),
        ];

        if (! $school->exists) {
            return $empty;
        }

        try {
            $needsTemplates = $screen === 'templates' || $screen === 'generation';
            $needsStudents = $screen === 'student-selection' || $screen === 'generation'
                || ($module === 'id-cards' && in_array($screen, ['bulk-generation', 'printing'], true));
            $needsCertificates = $module === 'certificates' && in_array($screen, ['preview', 'generation'], true);
            $templates = $needsTemplates
                ? DocumentTemplate::query()->where('school_id', $school->getKey())->latest()->limit(200)->get()
                : collect();

            return [
                'certTemplates' => $templates,
                'certificates' => $needsCertificates
                    ? Certificate::query()->where('school_id', $school->getKey())->with(['student', 'template', 'generator'])->latest()->limit(200)->get()
                    : collect(),
                'certStudents' => $needsStudents
                    ? Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(300)->get()
                    : collect(),
                'certificateTypes' => CertificateService::TYPES,
                'activeTemplates' => $templates->where('type', 'certificate')->where('status', 'active')->values(),
                'idCardTemplates' => $templates->where('type', 'id-card')->values(),
            ];
        } catch (Throwable) {
            return $empty;
        }
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function libraryBorrowers(School $school): array
    {
        try {
            $students = Student::query()
                ->where('school_id', $school->getKey())
                ->orderBy('first_name')
                ->limit(200)
                ->get()
                ->map(fn (Student $student): array => [
                    'value' => BookLoan::BORROWER_STUDENT.':'.$student->getKey(),
                    'label' => $student->full_name.' ('.($student->class_name ?: 'Student').')',
                ]);
            $staff = User::query()
                ->where('school_id', $school->getKey())
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(200)
                ->get()
                ->map(fn (User $user): array => [
                    'value' => BookLoan::BORROWER_USER.':'.$user->getKey(),
                    'label' => $user->name.' ('.ucfirst(str_replace('_', ' ', (string) $user->role)).')',
                ]);

            return $students->concat($staff)->all();
        } catch (Throwable) {
            return [];
        }
    }

    /** @return array<string, mixed> */
    private function emptyLibraryData(): array
    {
        return [
            'libraryBooks' => collect(),
            'libraryCopies' => collect(),
            'libraryReservations' => collect(),
            'libraryActiveLoans' => collect(),
            'libraryBorrowers' => collect(),
        ];
    }

    /** @return array<string, mixed> */
    private function emptyHostelData(): array
    {
        return [
            'hostelHostels' => collect(),
            'hostelRooms' => collect(),
            'hostelAllocations' => collect(),
            'hostelAttendance' => collect(),
            'hostelMessMenus' => collect(),
            'hostelComplaints' => collect(),
            'hostelLeaveRequests' => collect(),
            'hostelStudents' => collect(),
            'hostelUsers' => collect(),
        ];
    }

    /** @return array<string, mixed> */
    private function emptyHealthData(): array
    {
        return [
            'healthMedicalRecords' => collect(),
            'healthVisits' => collect(),
            'healthIncidents' => collect(),
            'healthContacts' => collect(),
            'healthStudents' => collect(),
            'healthUsers' => collect(),
        ];
    }
}
