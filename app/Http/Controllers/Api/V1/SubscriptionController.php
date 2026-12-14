<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Services\PermissionService;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function plans(SubscriptionService $subscriptions): JsonResponse
    {
        return response()->json(['data' => $subscriptions->plans()]);
    }

    public function current(TenantContext $context, SubscriptionService $subscriptions): JsonResponse
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        return response()->json(['data' => $subscriptions->current($tenant)]);
    }

    public function store(Request $request, TenantContext $context, SubscriptionService $subscriptions): JsonResponse
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        $this->authorizeManager($request, $tenant);
        $data = $request->validate(['plan_id' => ['required', 'integer', 'exists:subscription_plans,id'], 'interval' => ['required', 'in:monthly,annual'], 'coupon' => ['nullable', 'string', 'max:60']]);
        $school = School::query()->where('tenant_id', $tenant->id)->whereKey($request->user()->school_id)->first()
            ?? School::query()->where('tenant_id', $tenant->id)->sole();
        $subscription = $subscriptions->subscribe($tenant, $school, SubscriptionPlan::query()->findOrFail($data['plan_id']), $data['interval'], $data['coupon'] ?? null);

        return response()->json(['data' => $subscription], 201);
    }

    public function upgrade(Request $request, string $id, TenantContext $context, SubscriptionService $subscriptions): JsonResponse
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        $this->authorizeManager($request, $tenant);
        $data = $request->validate(['plan_id' => ['required', 'integer', 'exists:subscription_plans,id'], 'interval' => ['required', 'in:monthly,annual']]);
        $subscription = $tenant->subscriptions()->findOrFail($id);

        return response()->json(['data' => $subscriptions->changePlan($subscription, SubscriptionPlan::query()->findOrFail($data['plan_id']), $data['interval'])]);
    }

    public function renew(Request $request, string $id, TenantContext $context, SubscriptionService $subscriptions): JsonResponse
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        $this->authorizeManager($request, $tenant);

        return response()->json(['data' => $subscriptions->renew($tenant->subscriptions()->findOrFail($id))], 201);
    }

    public function cancel(Request $request, string $id, TenantContext $context, SubscriptionService $subscriptions): JsonResponse
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        $this->authorizeManager($request, $tenant);

        return response()->json(['data' => $subscriptions->cancel($tenant->subscriptions()->findOrFail($id))]);
    }

    public function usage(TenantContext $context, SubscriptionService $subscriptions): JsonResponse
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        return response()->json(['data' => $subscriptions->usage($tenant)]);
    }

    public function invoices(TenantContext $context): JsonResponse
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        $invoices = SubscriptionInvoice::query()
            ->whereHas('subscription', fn ($query) => $query->where('tenant_id', $tenant->id))
            ->with(['payments', 'items'])
            ->latest()
            ->paginate(25);

        return response()->json($invoices);
    }

    private function authorizeManager(Request $request, Tenant $tenant): void
    {
        abort_unless(app(PermissionService::class)->hasPlatformAccess($request->user()) || $tenant->memberships()->where('user_id', $request->user()->id)->whereIn('role', ['school_admin', 'school_owner', 'owner'])->where('status', 'active')->exists(), 403, 'Only a school owner can manage the subscription.');
    }
}
