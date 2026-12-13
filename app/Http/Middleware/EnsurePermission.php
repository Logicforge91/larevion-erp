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
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        abort_unless($user, 401);
        if ($permissions === []) {
            $endpoint = RoutePermissions::endpoint($request->route());
            $permissions = RoutePermissions::requirements([$endpoint])[$endpoint] ?? [];
            abort_if($permissions === [], 403, 'No permission policy configured.');
        }
        foreach ($permissions as $permission) {
            $routeName = (string) $request->route()?->getName();
            $routeUri = (string) $request->route()?->uri();
            if ($routeName === 'api.students.index' || $routeUri === 'api/v1/students') {
                abort_unless(app(PermissionService::class)->allowsAnyScope($user, $permission), 403, 'Permission denied.');

                continue;
            }
            if ((str_starts_with($routeName, 'api.students.') || str_starts_with($routeUri, 'api/v1/students/')) && $request->route('id')) {
                $student = Student::query()->findOrFail($request->route('id'));
                abort_unless(app(PermissionService::class)->allowsResource($user, $permission, $student, 'branch'), 403, 'Permission denied for this resource.');

                continue;
            }
            if ((str_starts_with($routeName, 'api.admissions.') || str_starts_with($routeUri, 'api/v1/admissions/')) && $request->route('id')) {
                $application = AdmissionApplication::query()->findOrFail($request->route('id'));
                abort_unless(app(PermissionService::class)->allowsResource($user, $permission, $application, 'branch'), 403, 'Permission denied for this resource.');

                continue;
            }
            $resourceRouteParameters = [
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
            foreach ($resourceRouteParameters as $parameter => [$modelClass, $permissionPrefix]) {
                $resourceId = $request->route($parameter);
                if ($resourceId) {
                    $resource = $resourceId instanceof $modelClass ? $resourceId : $modelClass::query()->findOrFail($resourceId);
                    abort_unless(app(PermissionService::class)->allowsResource($user, $permission, $resource, 'branch'), 403, 'Permission denied for this resource.');

                    continue 2;
                }
            }
            $scopeType = $request->route('scope_type');
            $scopeId = $request->route('scope_id') ? (int) $request->route('scope_id') : null;
            if (! is_string($scopeType) && $request->filled('branch_id') && $request->filled('class_id')) {
                abort_unless(app(PermissionService::class)->allows($user, $permission, 'branch', $request->integer('branch_id')) && app(PermissionService::class)->allows($user, $permission, 'class', $request->integer('class_id')), 403, 'Permission denied for this scope.');

                continue;
            } elseif (! is_string($scopeType) && $request->filled('branch_id')) {
                $scopeType = 'branch';
                $scopeId = $request->integer('branch_id');
            } elseif (! is_string($scopeType) && $request->filled('class_id')) {
                $scopeType = 'class';
                $scopeId = $request->integer('class_id');
            }
            abort_unless(app(PermissionService::class)->allows($user, $permission, is_string($scopeType) ? $scopeType : null, $scopeId), 403, 'Permission denied.');
        }

        return $next($request);
    }
}
