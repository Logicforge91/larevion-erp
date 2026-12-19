<?php

namespace App\Http\Middleware;

use App\Models\AdmissionApplication;
use App\Models\AdmissionEnquiry;
use App\Models\AttendanceRecord;
use App\Models\FeeInvoice;
use App\Models\Payment;
use App\Models\PaymentReconciliation;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Models\Student;
use App\Services\PermissionService;
use App\Support\RoutePermissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 401);
        $service = app(PermissionService::class);
        $endpoint = RoutePermissions::endpoint($request->route());
        $requirements = RoutePermissions::requirements([$endpoint]);
        $permissions = $requirements[$endpoint] ?? [];
        abort_if($permissions === [], 403, 'No permission policy configured.');

        $route = $request->route();
        $routeName = (string) $route?->getName();
        $routeUri = (string) $route?->uri();

        $studentListRoute = $routeName === 'api.students.index' || $routeUri === 'api/v1/students';
        $resourceId = $route->parameter('id');

        // Pre-load resources once so they are reused across all permission checks.
        $resources = [];
        foreach ($this->resourceRouteParameters() as $parameter => [$modelClass]) {
            $id = $route->parameter($parameter);
            if ($id && ! isset($resources[$parameter])) {
                $resources[$parameter] = $this->loadResource($parameter, $modelClass, $id);
            }
        }

        foreach ($permissions as $permission) {
            if ($studentListRoute) {
                abort_unless($service->allowsAnyScope($user, $permission), 403, 'Permission denied.');

                continue;
            }

            if (str_starts_with($routeName, 'api.students.') || str_starts_with($routeUri, 'api/v1/students/')) {
                $studentId = $resourceId ?? $route->parameter('student');
                if ($studentId) {
                    $student = $resources['student'] ?? $this->loadResource('student', Student::class, $studentId);
                    abort_unless($service->allowsResource($user, $permission, $student, 'branch'), 403, 'Permission denied for this resource.');
                }

                continue;
            }

            if (str_starts_with($routeName, 'api.admissions.') || str_starts_with($routeUri, 'api/v1/admissions/')) {
                $applicationId = $resourceId ?? $route->parameter('application');
                if ($applicationId) {
                    $application = $resources['application'] ?? $this->loadResource('application', AdmissionApplication::class, $applicationId);
                    abort_unless($service->allowsResource($user, $permission, $application, 'branch'), 403, 'Permission denied for this resource.');
                }

                continue;
            }

            $matched = false;
            foreach ($this->resourceRouteParameters() as $parameter => [$modelClass]) {
                $id = $route->parameter($parameter);
                if (! $id) {
                    continue;
                }
                $resource = $resources[$parameter] ?? $this->loadResource($parameter, $modelClass, $id);
                $resources[$parameter] = $resource;
                abort_unless($service->allowsResource($user, $permission, $resource, 'branch'), 403, 'Permission denied for this resource.');
                $matched = true;
                break;
            }

            if ($matched) {
                continue;
            }

            $scopeType = $route->parameter('scope_type');
            $scopeId = $route->parameter('scope_id');
            $scopeId = $scopeId ? (int) $scopeId : null;
            if (! is_string($scopeType) && $request->filled('branch_id') && $request->filled('class_id')) {
                abort_unless($service->allows($user, $permission, 'branch', $request->integer('branch_id')) && $service->allows($user, $permission, 'class', $request->integer('class_id')), 403, 'Permission denied for this scope.');

                continue;
            } elseif (! is_string($scopeType) && $request->filled('branch_id')) {
                $scopeType = 'branch';
                $scopeId = $request->integer('branch_id');
            } elseif (! is_string($scopeType) && $request->filled('class_id')) {
                $scopeType = 'class';
                $scopeId = $request->integer('class_id');
            }
            abort_unless($service->allows($user, $permission, is_string($scopeType) ? $scopeType : null, $scopeId), 403, 'Permission denied.');
        }

        return $next($request);
    }

    /**
     * @return array<string, array{0: class-string, 1: string}>
     */
    private function resourceRouteParameters(): array
    {
        return [
            'student' => [Student::class, 'students.'],
            'attendance' => [AttendanceRecord::class, 'attendance.'],
            'invoice' => [FeeInvoice::class, 'fees.'],
            'payment' => [Payment::class, 'fees.'],
            'refundRequest' => [RefundRequest::class, 'fees.'],
            'refund' => [Refund::class, 'fees.'],
            'reconciliation' => [PaymentReconciliation::class, 'fees.'],
            'application' => [AdmissionApplication::class, 'admissions.'],
            'enquiry' => [AdmissionEnquiry::class, 'admissions.'],
        ];
    }

    /**
     * @param  array{0: class-string, 1: string}  $config
     */
    private function loadResource(string $parameter, string $modelClass, $id): mixed
    {
        if ($id instanceof $modelClass) {
            return $id;
        }

        return $modelClass::query()->findOrFail($id);
    }
}
