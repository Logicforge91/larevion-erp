<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Student;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Vendor;
use App\Services\PermissionService;
use App\Support\WorkspaceRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function __construct(private readonly PermissionService $permissions) {}

    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '' || mb_strlen($term) < 2) {
            return response()->json(['data' => [], 'query' => $term]);
        }

        abort_if(mb_strlen($term) > 100, 422, 'Search terms may not exceed 100 characters.');

        $user = $request->user();
        $results = $this->permissions->hasPlatformAccess($user)
            ? $this->platformResults($term)
            : $this->schoolResults($user, $term);

        return response()->json([
            'data' => $results,
            'query' => $term,
        ]);
    }

    /** @return list<array{type: string, title: string, subtitle: string, href: string, icon: string}> */
    private function platformResults(string $term): array
    {
        $pattern = '%'.$term.'%';
        $results = collect();

        $results = $results->merge(School::withoutGlobalScope(TenantScope::class)
            ->where(fn (Builder $query): Builder => $query
                ->whereLike('name', $pattern)
                ->orWhereLike('slug', $pattern)
                ->orWhereLike('email', $pattern))
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'slug', 'status'])
            ->map(fn (School $school): array => $this->result(
                'School',
                $school->name,
                ($school->slug ?: 'No workspace slug').' · '.ucfirst((string) $school->status),
                route('super-admin.module', ['module' => 'school-details', 'workspace' => 'platform', 'school_id' => $school->getKey()], false),
                'school',
            )));

        $results = $results->merge(Vendor::query()
            ->where(fn (Builder $query): Builder => $query
                ->whereLike('business_name', $pattern)
                ->orWhereLike('email', $pattern)
                ->orWhereLike('slug', $pattern))
            ->orderBy('business_name')
            ->limit(5)
            ->get(['id', 'business_name', 'email', 'status'])
            ->map(fn (Vendor $vendor): array => $this->result(
                'Vendor',
                $vendor->business_name,
                ($vendor->email ?: 'No email').' · '.ucfirst((string) $vendor->status),
                route('super-admin.module', ['module' => 'vendors', 'workspace' => 'platform', 'search' => $term], false),
                'store',
            )));

        $results = $results->merge(User::withoutGlobalScope(TenantScope::class)
            ->where(fn (Builder $query): Builder => $query
                ->whereLike('name', $pattern)
                ->orWhereLike('email', $pattern))
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'email', 'role'])
            ->map(fn (User $user): array => $this->result(
                'User',
                $user->name,
                ($user->email ?: 'No email').' · '.str_replace('_', ' ', (string) $user->role),
                route('super-admin.module', ['module' => 'users', 'workspace' => 'platform', 'search' => $term], false),
                'users',
            )));

        $results = $results->merge(SupportTicket::withoutGlobalScope(TenantScope::class)
            ->where(fn (Builder $query): Builder => $query
                ->whereLike('subject', $pattern)
                ->orWhereLike('ticket_number', $pattern))
            ->latest('updated_at')
            ->limit(5)
            ->get(['id', 'ticket_number', 'subject', 'status'])
            ->map(fn (SupportTicket $ticket): array => $this->result(
                'Support ticket',
                $ticket->subject,
                ($ticket->ticket_number ?: 'No ticket number').' · '.str_replace('_', ' ', (string) $ticket->status),
                route('super-admin.module', ['module' => 'support-tickets', 'workspace' => 'platform', 'search' => $term], false),
                'question',
            )));

        return $results->take(20)->values()->all();
    }

    /** @return list<array{type: string, title: string, subtitle: string, href: string, icon: string}> */
    private function schoolResults(?User $user, string $term): array
    {
        if (! $user || ! $user->school_id) {
            return [];
        }

        $school = School::withoutGlobalScope(TenantScope::class)
            ->whereKey($user->school_id)
            ->where('status', 'active')
            ->first(['id', 'name', 'tenant_id', 'status']);
        if (! $school || ! $school->tenant_id || $school->tenant?->status !== 'active' || ! $user->tenantMemberships()
            ->withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $school->tenant_id)
            ->where('status', 'active')
            ->exists()) {
            return [];
        }

        $pattern = '%'.$term.'%';
        $results = collect();
        $results = $results->merge(collect([$school])->filter(fn (School $currentSchool): bool => str_contains(
            mb_strtolower($currentSchool->name.' '.$currentSchool->status),
            mb_strtolower($term),
        ))->map(fn (School $currentSchool): array => $this->result(
            'School',
            $currentSchool->name,
            'Current school · '.ucfirst((string) $currentSchool->status),
            WorkspaceRegistry::dashboardUrlForUser($user),
            'school',
        )));

        $studentPermission = $user->role.'.students.view';
        if ($this->permissions->allows($user, $studentPermission)) {
            $students = Student::withoutGlobalScope(TenantScope::class)
                ->where('school_id', $school->getKey())
                ->where(fn (Builder $query): Builder => $query
                    ->whereLike('first_name', $pattern)
                    ->orWhereLike('last_name', $pattern)
                    ->orWhereLike('admission_number', $pattern));
            $this->permissions->restrictStudentQuery($students, $user, (int) $school->getKey());
            $results = $results->merge($students
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->limit(8)
                ->get(['id', 'admission_number', 'first_name', 'last_name', 'class_name'])
                ->map(fn (Student $student): array => $this->result(
                    'Student',
                    $student->full_name,
                    ($student->admission_number ?: 'No admission number').' · '.($student->class_name ?: 'Class not assigned'),
                    in_array($user->role, ['school_admin', 'principal'], true)
                        ? route('school-admin.students.show', ['admissionNumber' => $student->admission_number], false)
                        : route('teacher.screen', ['screen' => 'student-list'], false),
                    'student',
                )));
        }

        $userPermission = $user->role.'.users.view';
        if ($this->permissions->allows($user, $userPermission)) {
            $results = $results->merge(User::withoutGlobalScope(TenantScope::class)
                ->where('school_id', $school->getKey())
                ->where(fn (Builder $query): Builder => $query
                    ->whereLike('name', $pattern)
                    ->orWhereLike('email', $pattern))
                ->orderBy('name')
                ->limit(8)
                ->get(['id', 'name', 'email', 'role'])
                ->map(fn (User $matchedUser): array => $this->result(
                    'Workspace user',
                    $matchedUser->name,
                    ($matchedUser->email ?: 'No email').' · '.str_replace('_', ' ', (string) $matchedUser->role),
                    route('school-admin.users.index', [], false),
                    'users',
                )));
        }

        return $results->take(20)->values()->all();
    }

    /** @return array{type: string, title: string, subtitle: string, href: string, icon: string} */
    private function result(string $type, string $title, string $subtitle, string $href, string $icon): array
    {
        return compact('type', 'title', 'subtitle', 'href', 'icon');
    }
}
