<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\FeatureFlag;
use App\Models\SubscriptionPlan;
use App\Services\AuthorizationService;
use App\Services\PlatformAuditService;
use App\Services\SubscriptionService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubscriptionPlanController extends Controller
{
    public function store(Request $request, SubscriptionService $subscriptions, PlatformAuditService $audit): RedirectResponse
    {
        $this->authorizePlatform($request, 'platform.plans.create');
        $plan = $subscriptions->createPlan($this->validatedPlan($request));
        $audit->record($request, 'platform.subscription_plan.created', $plan);

        return back()->with('status', "Plan {$plan->name} created.");
    }

    public function update(Request $request, SubscriptionPlan $plan, SubscriptionService $subscriptions, PlatformAuditService $audit): RedirectResponse
    {
        $this->authorizePlatform($request, 'platform.plans.edit');
        $plan = $subscriptions->updatePlan($plan, $this->validatedPlan($request, $plan));
        $audit->record($request, 'platform.subscription_plan.updated', $plan);

        return back()->with('status', "Plan {$plan->name} updated.");
    }

    public function destroy(Request $request, SubscriptionPlan $plan, PlatformAuditService $audit): RedirectResponse
    {
        $this->authorizePlatform($request, 'platform.plans.archive');
        abort_if($plan->subscriptions()->exists(), 409, 'Plans with subscriptions cannot be deleted. Deactivate the plan instead.');
        $plan->delete();
        $audit->record($request, 'platform.subscription_plan.deleted', $plan);

        return back()->with('status', 'Subscription plan deleted.');
    }

    /** @return array<string, mixed> */
    private function validatedPlan(Request $request, ?SubscriptionPlan $plan = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('subscription_plans', 'code')->ignore($plan?->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'monthly_price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'annual_price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'currency' => ['required', 'string', 'size:3'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'is_active' => ['sometimes', 'boolean'],
            'features' => ['sometimes', 'array'],
            'features.*' => ['string', 'max:100'],
            'limits' => ['sometimes', 'array'],
            'limits.*' => ['nullable', 'integer', 'min:0'],
        ]);
        $featureKeys = FeatureFlag::query()->where('is_active', true)->pluck('key')->all();
        $selectedFeatures = collect($data['features'] ?? [])->filter()->values()->all();
        validator(['features' => $selectedFeatures], ['features.*' => [Rule::in($featureKeys)]])->validate();
        $limits = collect($data['limits'] ?? [])->filter(fn ($quantity): bool => $quantity !== null && $quantity !== '')->map(fn ($quantity, $metric): array => [
            'metric' => $metric,
            'quantity' => (int) $quantity,
        ])->values()->all();

        return [
            ...$data,
            'monthly_price' => Money::toMinor($data['monthly_price']),
            'annual_price' => Money::toMinor($data['annual_price']),
            'currency' => strtoupper($data['currency']),
            'features' => collect($selectedFeatures)->map(fn (string $feature): array => ['feature' => $feature, 'enabled' => true])->all(),
            'limits' => $limits,
        ];
    }

    private function authorizePlatform(Request $request, string $permission): void
    {
        abort_unless(app(AuthorizationService::class)->allowsPlatform($request->user(), $permission), 403, 'Permission denied.');
    }
}
