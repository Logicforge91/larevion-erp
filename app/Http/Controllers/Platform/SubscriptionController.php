<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\ChangeSubscriptionPlanRequest;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\AuthorizationService;
use App\Services\PlatformAuditService;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function changePlan(ChangeSubscriptionPlanRequest $request, int $id, SubscriptionService $subscriptions, PlatformAuditService $audit): RedirectResponse
    {
        abort_unless(app(AuthorizationService::class)->allowsPlatform($request->user(), 'platform.subscriptions.manage'), 403, 'Permission denied.');
        $subscription = Subscription::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $data = $request->validated();

        if ($subscription->cancel_at_period_end || ! in_array($subscription->status, ['active', 'trialing', 'grace_period'], true)) {
            return back()->withErrors(['plan_id' => 'Only current subscriptions without a scheduled cancellation can change plans.']);
        }

        $plan = SubscriptionPlan::query()->findOrFail($data['plan_id']);
        $subscription = $subscriptions->changePlan($subscription, $plan, $data['billing_interval']);
        $audit->record($request, 'platform.subscription.plan_change_scheduled', $subscription);

        return back()->with('status', 'Plan change scheduled. It takes effect after the renewal invoice is paid.');
    }

    public function cancel(Request $request, int $id, SubscriptionService $subscriptions, PlatformAuditService $audit): RedirectResponse
    {
        abort_unless(app(AuthorizationService::class)->allowsPlatform($request->user(), 'platform.subscriptions.cancel'), 403, 'Permission denied.');
        $subscription = Subscription::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $subscription = $subscriptions->cancel($subscription);
        $audit->record($request, 'platform.subscription.cancel_scheduled', $subscription);

        return back()->with('status', 'Subscription cancellation scheduled for the end of the current period.');
    }
}
