<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'password' => 'password',
        ]);

        $school = School::updateOrCreate(['slug' => 'northbridge-academy'], [
            'name' => 'Northbridge Academy',
            'address' => '18 Lake View Road, Colombo',
            'phone' => '+94 11 245 6800',
            'email' => 'admin@northbridge.edu',
            'timezone' => 'Asia/Colombo',
            'currency' => 'INR',
            'status' => 'active',
        ]);
        $branch = Branch::updateOrCreate(['school_id' => $school->id, 'code' => 'MAIN'], [
            'name' => 'Main branch',
            'address' => $school->address,
            'phone' => $school->phone,
            'is_active' => true,
        ]);
        $academicYear = AcademicYear::updateOrCreate(['school_id' => $school->id, 'name' => '2026 / 27'], [
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'is_current' => true,
        ]);
        $user->update(['school_id' => $school->id, 'role' => 'school_admin']);

        foreach (config('portals.demo_credentials', []) as $role => $credentials) {
            $demoUser = User::query()->firstOrNew(['email' => $credentials['email']]);
            $demoUser->forceFill([
                'name' => ucfirst($role).' Demo',
                'email_verified_at' => now(),
                'password' => $credentials['password'],
                'school_id' => $school->id,
                'role' => $role,
                'is_active' => true,
            ])->save();
        }

        foreach ([
            ['admission_number' => 'ADM-001', 'first_name' => 'Student', 'last_name' => 'A', 'class_name' => '10', 'section' => 'A', 'roll_number' => 1],
            ['admission_number' => 'ADM-002', 'first_name' => 'Student', 'last_name' => 'B', 'class_name' => '10', 'section' => 'B', 'roll_number' => 2],
            ['admission_number' => 'ADM-003', 'first_name' => 'Student', 'last_name' => 'C', 'class_name' => '9', 'section' => 'A', 'roll_number' => 3],
            ['admission_number' => 'ADM-004', 'first_name' => 'Student', 'last_name' => 'D', 'class_name' => '8', 'section' => 'A', 'roll_number' => 4],
            ['admission_number' => 'ADM-005', 'first_name' => 'Student', 'last_name' => 'E', 'class_name' => '9', 'section' => 'B', 'roll_number' => 5],
            ['admission_number' => 'ADM-006', 'first_name' => 'Student', 'last_name' => 'F', 'class_name' => '10', 'section' => 'A', 'roll_number' => 6],
        ] as $student) {
            Student::updateOrCreate(
                ['school_id' => $school->id, 'admission_number' => $student['admission_number']],
                $student + ['branch_id' => $branch->id, 'academic_year_id' => $academicYear->id, 'status' => 'active'],
            );
        }
    }
}
