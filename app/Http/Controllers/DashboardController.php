<?php

namespace App\Http\Controllers;

use App\Models\AdmissionApplication;
use App\Models\School;
use App\Models\Student;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(private readonly SchoolWorkspace $workspace) {}

    public function index(): View
    {
        $school = $this->workspace->current();
        $recentSchools = collect();
        $schoolCount = 0;
        $activeSchools = 0;
        $studentCount = 0;
        $pendingApprovals = 0;

        try {
            $schoolCount = School::query()->count();
            $activeSchools = School::query()->whereIn('status', ['active', 'approved'])->count();
            $studentCount = Student::query()->whereNotNull('school_id')->count();
            $recentSchools = School::query()->withCount('students')->latest('id')->limit(5)->get();
            $pendingApprovals = AdmissionApplication::query()->whereIn('status', ['pending', 'submitted', 'under_review'])->count();
        } catch (Throwable) {
            // Keep the dashboard available while the database is unavailable.
        }

        return view('welcome', [
            'school' => $school,
            'schoolCount' => $schoolCount,
            'activeSchools' => $activeSchools,
            'studentCount' => $studentCount,
            'activeVendors' => 0,
            'monthlyRevenue' => 0,
            'pendingApprovals' => $pendingApprovals,
            'recentSchools' => $recentSchools,
            'portals' => $this->portals(),
        ]);
    }

    private function portals(): array
    {
        return [
            ['icon' => 'shield', 'tone' => 'purple', 'name' => 'Super Admin Portal', 'description' => 'Manage network governance and platform settings.', 'platforms' => ['Web']],
            ['icon' => 'school', 'tone' => 'blue', 'name' => 'School Admin Portal', 'description' => 'Run schools, branches, users and operations.', 'platforms' => ['Web']],
            ['icon' => 'graduation', 'tone' => 'green', 'name' => 'Principal Portal', 'description' => 'Lead academic performance and school outcomes.', 'platforms' => ['Web']],
            ['icon' => 'book', 'tone' => 'blue', 'name' => 'Teacher Portal', 'description' => 'Plan lessons, attendance and assessments.', 'platforms' => ['Web', 'Mobile']],
            ['icon' => 'student', 'tone' => 'orange', 'name' => 'Student Portal', 'description' => 'Give learners one place for classes and progress.', 'platforms' => ['Web', 'Mobile']],
            ['icon' => 'heart', 'tone' => 'pink', 'name' => 'Parent Portal', 'description' => 'Keep families connected to learning and payments.', 'platforms' => ['Web', 'Mobile']],
            ['icon' => 'calculator', 'tone' => 'green', 'name' => 'Accountant Portal', 'description' => 'Control fees, invoices and financial reporting.', 'platforms' => ['Web']],
            ['icon' => 'briefcase', 'tone' => 'purple', 'name' => 'HR Portal', 'description' => 'Support people operations and compliance.', 'platforms' => ['Web']],
            ['icon' => 'store', 'tone' => 'orange', 'name' => 'Vendor Portal', 'description' => 'Connect approved suppliers to schools.', 'platforms' => ['Web', 'Mobile']],
            ['icon' => 'marketplace', 'tone' => 'blue', 'name' => 'Marketplace', 'description' => 'Discover approved school resources and partners.', 'platforms' => ['Web', 'Mobile']],
            ['icon' => 'school', 'tone' => 'purple', 'name' => 'School Public Website', 'description' => 'Publish school information, locations and admissions details.', 'platforms' => ['Responsive Web']],
        ];
    }
}
