<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformTransaction;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\SubscriptionCoupon;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Services\PlatformAuditService;
use App\Services\SubscriptionService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SubscriptionPlanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);
        $data = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = SubscriptionPlan::query()->with(['features', 'limits'])->orderBy('monthly_price');
        if (array_key_exists('is_active', $data)) {
            $query->where('is_active', $data['is_active']);
        }
        if (! empty($data['search'])) {
            $query->where(fn (Builder $plans) => $plans->where('name', 'like', '%'.$data['search'].'%')->orWhere('code', 'like', '%'.$data['search'].'%'));
        }

        return ApiResponse::paginated($query->paginate($data['per_page'] ?? 25));
    }

    public function show(SubscriptionPlan $plan): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);

        return response()->json(['data' => $plan->load(['features', 'limits'])]);
    }

    public function store(Request $request, SubscriptionService $subscriptions, PlatformAuditService $audit): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);
        $data = $this->validatedPlan($request);
        $plan = $subscriptions->createPlan($data);
        $audit->record($request, 'platform.subscription_plan.created', $plan);

        return response()->json(['data' => $plan], 201);
    }

    public function update(Request $request, SubscriptionPlan $plan, SubscriptionService $subscriptions, PlatformAuditService $audit): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);
        $data = $this->validatedPlan($request, $plan);
        $plan = $subscriptions->updatePlan($plan, $data);
        $audit->record($request, 'platform.subscription_plan.updated', $plan);

        return response()->json(['data' => $plan]);
    }

    public function destroy(Request $request, SubscriptionPlan $plan, PlatformAuditService $audit): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);
        abort_if($plan->subscriptions()->exists(), 409, 'Plans with subscriptions cannot be deleted. Deactivate the plan instead.');
        $plan->delete();
        $audit->record($request, 'platform.subscription_plan.deleted', $plan);

        return response()->json(['message' => 'Subscription plan deleted.']);
    }

    public function createCoupon(Request $request, PlatformAuditService $audit): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('subscription_coupons', 'code')],
            'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
            'discount_amount' => ['required', 'integer', 'min:1'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        abort_if($data['discount_type'] === 'percent' && $data['discount_amount'] > 100, 422, 'Percent discounts cannot exceed 100.');

        $coupon = SubscriptionCoupon::query()->create($data);
        $audit->record($request, 'platform.subscription_coupon.created', $coupon);

        return response()->json(['data' => $coupon], 201);
    }

    public function createPayment(Request $request, SubscriptionInvoice $invoice, PlatformAuditService $audit): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);
        abort_unless($invoice->status === 'open', 409, 'Only open invoices can receive payments.');
        $data = $request->validate(['provider' => ['sometimes', 'string', 'max:60'], 'provider_reference' => ['nullable', 'string', 'max:150', 'unique:subscription_payments,provider_reference']]);
        $payment = $invoice->payments()->create([
            'status' => 'pending',
            'provider' => $data['provider'] ?? 'manual',
            'provider_reference' => $data['provider_reference'] ?? null,
            'currency' => $invoice->currency,
            'amount' => $invoice->total,
        ]);
        $subscription = Subscription::withoutGlobalScope(TenantScope::class)->findOrFail($invoice->subscription_id);
        PlatformTransaction::query()->updateOrCreate(
            ['subscription_payment_id' => $payment->id],
            [
                'tenant_id' => $subscription->tenant_id,
                'subscription_invoice_id' => $invoice->id,
                'type' => 'subscription_payment',
                'reference' => $payment->provider_reference,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'status' => 'pending',
                'provider' => $payment->provider,
            ],
        );
        $audit->record($request, 'platform.subscription_payment.created', $payment);

        return response()->json(['data' => $payment], 201);
    }

    public function reconcilePayment(Request $request, SubscriptionPayment $payment, SubscriptionService $subscriptions, PlatformAuditService $audit): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);
        $data = $request->validate(['status' => ['required', Rule::in(['succeeded', 'failed'])], 'provider_reference' => ['nullable', 'string', 'max:150', Rule::unique('subscription_payments', 'provider_reference')->ignore($payment->id)]]);
        $payment = $subscriptions->reconcilePayment($payment, $request->user(), $data['status'], $data['provider_reference'] ?? $payment->provider_reference);
        $invoice = $payment->load('invoice')->invoice;
        $subscription = Subscription::withoutGlobalScope(TenantScope::class)->find($invoice?->subscription_id);
        PlatformTransaction::query()->updateOrCreate(
            ['subscription_payment_id' => $payment->id],
            [
                'tenant_id' => $subscription?->tenant_id,
                'subscription_invoice_id' => $invoice?->id,
                'type' => 'subscription_payment',
                'reference' => $payment->provider_reference,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'status' => $payment->status,
                'provider' => $payment->provider,
                'recorded_by' => $request->user()->getKey(),
                'occurred_at' => $payment->reconciled_at ?? now(),
            ],
        );
        $audit->record($request, 'platform.subscription_payment.reconciled', $payment, ['status' => $payment->status]);

        return response()->json(['data' => $payment->load('invoice')]);
    }

    /** @return array<string, mixed> */
    private function validatedPlan(Request $request, ?SubscriptionPlan $plan = null): array
    {
        $codeRule = Rule::unique('subscription_plans', 'code');
        if ($plan) {
            $codeRule = $codeRule->ignore($plan->id);
        }

        return $request->validate([
            'code' => [$plan ? 'sometimes' : 'required', 'string', 'max:60', 'alpha_dash', $codeRule],
            'name' => [$plan ? 'sometimes' : 'required', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'monthly_price' => [$plan ? 'sometimes' : 'required', 'integer', 'min:0'],
            'annual_price' => [$plan ? 'sometimes' : 'required', 'integer', 'min:0'],
            'currency' => [$plan ? 'sometimes' : 'required', 'string', 'size:3'],
            'trial_days' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'is_active' => ['sometimes', 'boolean'],
            'features' => ['sometimes', 'array'],
            'features.*.feature' => ['required', 'string', 'max:100'],
            'features.*.enabled' => ['sometimes', 'boolean'],
            'limits' => ['sometimes', 'array'],
            'limits.*.metric' => ['required', 'string', 'max:100'],
            'limits.*.quantity' => ['required', 'integer', 'min:0'],
            'limits.*.overage_unit_amount' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
