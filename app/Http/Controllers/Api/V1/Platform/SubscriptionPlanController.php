<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionCoupon;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SubscriptionPlanController extends Controller
{
    public function store(Request $request, SubscriptionService $subscriptions): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('subscription_plans', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'monthly_price' => ['required', 'integer', 'min:0'],
            'annual_price' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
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

        return response()->json(['data' => $subscriptions->createPlan($data)], 201);
    }

    public function createCoupon(Request $request): JsonResponse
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

        return response()->json(['data' => SubscriptionCoupon::query()->create($data)], 201);
    }

    public function createPayment(Request $request, SubscriptionInvoice $invoice): JsonResponse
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

        return response()->json(['data' => $payment], 201);
    }

    public function reconcilePayment(Request $request, SubscriptionPayment $payment, SubscriptionService $subscriptions): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);
        $data = $request->validate(['status' => ['required', Rule::in(['succeeded', 'failed'])], 'provider_reference' => ['nullable', 'string', 'max:150', Rule::unique('subscription_payments', 'provider_reference')->ignore($payment->id)]]);

        return response()->json(['data' => $subscriptions->reconcilePayment($payment, $request->user(), $data['status'], $data['provider_reference'] ?? $payment->provider_reference)]);
    }
}
