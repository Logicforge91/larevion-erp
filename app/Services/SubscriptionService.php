<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\PlatformTransaction;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\SubscriptionCoupon;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionUsage;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\SubscriptionRenewalReminder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class SubscriptionService
{
    public function plans(): Collection
    {
        return SubscriptionPlan::query()->where('is_active', true)->with(['features', 'limits'])->orderBy('monthly_price')->get();
    }

    public function current(Tenant $tenant): ?Subscription
    {
        return Subscription::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->with(['plan.features', 'plan.limits', 'items', 'invoices' => fn ($query) => $query->latest()->limit(10)])
            ->latest()
            ->first();
    }

    public function subscribe(Tenant $tenant, School $school, SubscriptionPlan $plan, string $interval, ?string $couponCode = null): Subscription
    {
        abort_unless($plan->is_active, 422, 'This plan is not available.');
        abort_unless(in_array($interval, ['monthly', 'annual'], true), 422, 'Billing interval must be monthly or annual.');
        abort_unless((int) $school->tenant_id === (int) $tenant->id, 404);

        return DB::transaction(function () use ($tenant, $school, $plan, $interval, $couponCode): Subscription {
            $current = Subscription::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->whereIn('status', ['pending_activation', 'trialing', 'active', 'grace_period', 'past_due'])->lockForUpdate()->first();
            abort_if($current, 409, 'This tenant already has a subscription. Use the plan change endpoint.');

            $coupon = $couponCode ? $this->resolveCoupon($couponCode) : null;
            $now = now();
            $trialEnd = $plan->trial_days > 0 ? $now->copy()->addDays($plan->trial_days) : null;
            $subscription = Subscription::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'school_id' => $school->id,
                'subscription_plan_id' => $plan->id,
                'coupon_id' => $coupon?->id,
                'billing_interval' => $interval,
                'status' => $trialEnd ? 'trialing' : 'incomplete',
                'starts_at' => $now,
                'trial_ends_at' => $trialEnd,
                'current_period_start' => $now,
                'current_period_end' => $trialEnd ?? $this->periodEnd($now, $interval),
            ]);
            $this->syncTenantEntitlements($subscription);
            if ($coupon) {
                $coupon->increment('redemptions');
            }

            if (! $trialEnd) {
                $this->createInvoice($subscription, $plan, $plan->priceFor($interval), $now, $this->periodEnd($now, $interval), $coupon);
            }

            return $subscription->load(['plan.features', 'plan.limits', 'invoices']);
        });
    }

    public function provisionPending(Tenant $tenant, School $school, ?SubscriptionPlan $plan = null): Subscription
    {
        $plan ??= SubscriptionPlan::query()->where('code', 'basic')->where('is_active', true)->first()
            ?? SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();

        return Subscription::withoutGlobalScope(TenantScope::class)->firstOrCreate(
            ['tenant_id' => $tenant->id],
            ['school_id' => $school->id, 'subscription_plan_id' => $plan->id, 'billing_interval' => 'monthly', 'status' => 'pending_activation'],
        );
    }

    public function activatePendingForTenant(Tenant $tenant, bool $syncPlanLimits = true): void
    {
        $subscription = Subscription::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->where('status', 'pending_activation')->with('plan')->first();
        if (! $subscription) {
            return;
        }

        $startedAt = now();
        $trialEnd = $subscription->plan->trial_days > 0 ? $startedAt->copy()->addDays($subscription->plan->trial_days) : null;
        $subscription->update([
            'status' => $trialEnd ? 'trialing' : 'incomplete',
            'starts_at' => $startedAt,
            'trial_ends_at' => $trialEnd,
            'current_period_start' => $startedAt,
            'current_period_end' => $trialEnd ?? $this->periodEnd($startedAt, $subscription->billing_interval),
        ]);
        $this->syncTenantEntitlements($subscription->refresh(), $syncPlanLimits);

        if (! $trialEnd) {
            $this->createInvoice($subscription, $subscription->plan, $subscription->plan->priceFor($subscription->billing_interval), $startedAt, $this->periodEnd($startedAt, $subscription->billing_interval));
        }
    }

    public function changePlan(Subscription $subscription, SubscriptionPlan $plan, string $interval): Subscription
    {
        abort_unless($plan->is_active, 422, 'This plan is not available.');
        abort_unless(in_array($interval, ['monthly', 'annual'], true), 422, 'Billing interval must be monthly or annual.');
        abort_unless(in_array($subscription->status, ['active', 'trialing', 'grace_period'], true), 409, 'Only a current subscription can be changed.');

        $subscription->update(['pending_plan_id' => $plan->id, 'pending_billing_interval' => $interval]);

        return $subscription->refresh()->load(['plan', 'pendingPlan']);
    }

    public function renew(Subscription $subscription): SubscriptionInvoice
    {
        abort_unless(! $subscription->cancel_at_period_end, 409, 'This subscription is already scheduled to cancel.');
        abort_unless(in_array($subscription->status, ['active', 'trialing', 'grace_period', 'past_due'], true), 409, 'This subscription cannot be renewed.');
        $start = $subscription->current_period_end ?? now();
        $end = $this->periodEnd($start, $subscription->pending_billing_interval ?? $subscription->billing_interval);

        return DB::transaction(function () use ($subscription, $start, $end): SubscriptionInvoice {
            $existing = $subscription->invoices()->where('period_start', $start)->first();
            if ($existing) {
                return $existing->load('payments');
            }

            $plan = $subscription->pendingPlan ?? $subscription->plan;
            $interval = $subscription->pending_billing_interval ?? $subscription->billing_interval;
            [$overageAmount, $overageItems] = $this->calculateOverages($subscription->tenant, $plan);
            $invoice = $this->createInvoice($subscription, $plan, $plan->priceFor($interval) + $overageAmount, $start, $end, $subscription->coupon, $overageItems, $interval);

            return $invoice->load('payments');
        });
    }

    public function cancel(Subscription $subscription): Subscription
    {
        abort_unless(in_array($subscription->status, ['trialing', 'active', 'grace_period', 'past_due'], true), 409, 'This subscription cannot be canceled.');
        $subscription->update(['cancel_at_period_end' => true]);

        return $subscription->refresh();
    }

    public function reconcilePayment(SubscriptionPayment $payment, User $reviewer, string $status, ?string $reference = null): SubscriptionPayment
    {
        abort_unless(in_array($status, ['succeeded', 'failed'], true), 422, 'Payment reconciliation status must be succeeded or failed.');

        return DB::transaction(function () use ($payment, $reviewer, $status, $reference): SubscriptionPayment {
            $payment = SubscriptionPayment::query()->with(['invoice.subscription' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])->lockForUpdate()->findOrFail($payment->id);
            abort_unless($payment->status === 'pending', 409, 'Only pending payments can be reconciled.');
            $invoice = $payment->invoice;
            $subscription = $invoice->subscription;
            abort_unless($invoice->status === 'open', 409, 'This invoice is no longer payable.');
            $payment->update(['status' => $status, 'provider_reference' => $reference, 'reconciled_by' => $reviewer->id, 'reconciled_at' => now()]);

            if ($status === 'succeeded') {
                abort_unless($payment->amount === $invoice->total && $payment->currency === $invoice->currency, 422, 'Payment amount and currency must match the invoice.');
                $invoice->update(['status' => 'paid', 'paid_at' => now()]);
                if ($subscription->pending_plan_id) {
                    $subscription->update(['subscription_plan_id' => $subscription->pending_plan_id, 'pending_plan_id' => null, 'billing_interval' => $subscription->pending_billing_interval ?? $subscription->billing_interval, 'pending_billing_interval' => null]);
                    $this->syncTenantEntitlements($subscription->refresh());
                }
                if ($subscription->suspended_by_billing && $subscription->tenant->suspension_reason === 'subscription_past_due') {
                    $subscription->tenant->forceFill(['status' => 'active', 'suspension_reason' => null])->save();
                    School::withoutGlobalScope(TenantScope::class)->where('tenant_id', $subscription->tenant_id)->where('status', 'suspended')->update(['status' => 'active']);
                    $subscription->update(['suspended_by_billing' => false]);
                }
                $subscription->update(['status' => 'active', 'trial_ends_at' => null, 'current_period_start' => $invoice->period_start ?? now(), 'current_period_end' => $invoice->period_end, 'grace_ends_at' => null, 'cancel_at_period_end' => false]);
            }

            return $payment->refresh();
        });
    }

    public function usage(Tenant $tenant): array
    {
        $schoolIds = School::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->pluck('id');
        $current = [
            'students' => Student::withoutGlobalScope(TenantScope::class)->whereIn('school_id', $schoolIds)->count(),
            'branches' => Branch::withoutGlobalScope(TenantScope::class)->whereIn('school_id', $schoolIds)->count(),
            'users' => User::withoutGlobalScope(TenantScope::class)->whereIn('school_id', $schoolIds)->count(),
        ];

        return collect($current)->map(fn (int $quantity, string $metric): array => [
            'used' => $quantity,
            'limit' => $this->limitFor($tenant, $metric) ?? $tenant->limits[$metric] ?? null,
        ])->all();
    }

    public function calculateUsage(): int
    {
        $count = 0;
        Tenant::query()->whereHas('schools', fn ($query) => $query->withoutGlobalScope(TenantScope::class))->with(['schools' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])->chunkById(100, function ($tenants) use (&$count): void {
            foreach ($tenants as $tenant) {
                $schoolIds = $tenant->schools->modelKeys();
                foreach ([
                    'students' => Student::withoutGlobalScope(TenantScope::class)->whereIn('school_id', $schoolIds)->count(),
                    'branches' => Branch::withoutGlobalScope(TenantScope::class)->whereIn('school_id', $schoolIds)->count(),
                    'users' => User::withoutGlobalScope(TenantScope::class)->whereIn('school_id', $schoolIds)->count(),
                ] as $metric => $quantity) {
                    SubscriptionUsage::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                        ['tenant_id' => $tenant->id, 'metric' => $metric, 'period_start' => now()->toDateString()],
                        ['quantity' => $quantity],
                    );
                    $count++;
                }
            }
        });

        return $count;
    }

    public function featureEnabled(Tenant $tenant, string $feature): bool
    {
        return $this->enabledFeatures($tenant, [$feature]) !== [];
    }

    /**
     * @param  list<string>  $features
     * @return list<string>
     */
    public function enabledFeatures(Tenant $tenant, array $features): array
    {
        if ($features === []) {
            return [];
        }

        $disabled = $tenant->features()->withoutGlobalScope(TenantScope::class)
            ->whereIn('feature', $features)
            ->where('enabled', false)
            ->pluck('feature')->all();
        $requested = array_diff($features, $disabled);
        if ($requested === []) {
            return [];
        }

        $subscription = Subscription::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->whereIn('status', ['trialing', 'active', 'grace_period'])->with('plan.features')->latest()->first();
        $enabled = $subscription?->plan?->features->where('enabled', true)->pluck('feature')->all() ?? [];

        return array_values(array_intersect($requested, $enabled));
    }

    public function limitFor(Tenant $tenant, string $metric): ?int
    {
        if (isset($tenant->limits[$metric])) {
            return (int) $tenant->limits[$metric];
        }
        $subscription = Subscription::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->whereIn('status', ['trialing', 'active', 'grace_period'])->with('plan.limits')->latest()->first();

        return $subscription?->plan->limits->firstWhere('metric', $metric)?->quantity;
    }

    public function assertWithinLimit(Tenant $tenant, string $metric, int $currentCount): void
    {
        $limit = $this->limitFor($tenant, $metric);
        abort_if($limit !== null && $currentCount >= $limit && ! $this->allowsMeteredOverage($tenant, $metric), 422, "The subscription limit for {$metric} has been reached.");
    }

    public function checkExpired(): int
    {
        $count = 0;
        Subscription::withoutGlobalScope(TenantScope::class)->whereIn('status', ['active', 'trialing'])->whereNotNull('current_period_end')->where('current_period_end', '<=', now())->chunkById(100, function ($subscriptions) use (&$count): void {
            foreach ($subscriptions as $subscription) {
                if ($subscription->cancel_at_period_end) {
                    $subscription->update(['status' => 'canceled', 'canceled_at' => now()]);
                } else {
                    $subscription->update(['status' => 'grace_period', 'grace_ends_at' => $subscription->grace_ends_at ?? now()->addDays(7)]);
                }
                $count++;
            }
        });

        return $count;
    }

    public function sendRenewalReminders(): int
    {
        $count = 0;
        Subscription::withoutGlobalScope(TenantScope::class)->whereIn('status', ['active', 'trialing'])->where('current_period_end', '>', now())->where('current_period_end', '<=', now()->addDays(7))->with(['plan', 'school.contacts' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])->chunkById(100, function ($subscriptions) use (&$count): void {
            foreach ($subscriptions as $subscription) {
                $emails = $subscription->school->contacts->where('is_primary', true)->pluck('email')->unique();
                foreach ($emails as $email) {
                    Notification::route('mail', $email)->notify(new SubscriptionRenewalReminder($subscription));
                }
                $count++;
            }
        });

        return $count;
    }

    public function generateRecurringInvoices(): int
    {
        $count = 0;
        Subscription::withoutGlobalScope(TenantScope::class)->whereIn('status', ['active', 'trialing', 'grace_period'])->whereNotNull('current_period_end')->where('current_period_end', '<=', now()->addDays(7))->with(['plan', 'pendingPlan', 'coupon'])->chunkById(100, function ($subscriptions) use (&$count): void {
            foreach ($subscriptions as $subscription) {
                if ($subscription->cancel_at_period_end) {
                    if ($subscription->current_period_end <= now()) {
                        $subscription->update(['status' => 'canceled', 'canceled_at' => now()]);
                    }

                    continue;
                }
                $invoice = $this->renew($subscription);
                if ($invoice->wasRecentlyCreated) {
                    $count++;
                }
            }
        });

        return $count;
    }

    public function applyGracePeriodPolicy(): int
    {
        $count = 0;
        Subscription::withoutGlobalScope(TenantScope::class)->where('status', 'grace_period')->whereNotNull('grace_ends_at')->where('grace_ends_at', '<=', now())->with('tenant')->chunkById(100, function ($subscriptions) use (&$count): void {
            foreach ($subscriptions as $subscription) {
                DB::transaction(function () use ($subscription): void {
                    $subscription->update(['status' => 'past_due']);
                    if ($subscription->tenant->status === 'active') {
                        $subscription->tenant->update(['status' => 'suspended', 'suspension_reason' => 'subscription_past_due']);
                        School::withoutGlobalScope(TenantScope::class)->where('tenant_id', $subscription->tenant_id)->where('status', 'active')->update(['status' => 'suspended']);
                        $subscription->update(['suspended_by_billing' => true]);
                    }
                });
                $count++;
            }
        });

        return $count;
    }

    public function createPlan(array $data): SubscriptionPlan
    {
        return DB::transaction(function () use ($data): SubscriptionPlan {
            $plan = SubscriptionPlan::query()->create(collect($data)->except(['features', 'limits'])->all());
            foreach ($data['features'] ?? [] as $feature) {
                $plan->features()->create(['feature' => $feature['feature'], 'enabled' => $feature['enabled'] ?? true]);
            }
            foreach ($data['limits'] ?? [] as $limit) {
                $plan->limits()->create($limit);
            }

            return $plan->load(['features', 'limits']);
        });
    }

    public function updatePlan(SubscriptionPlan $plan, array $data): SubscriptionPlan
    {
        return DB::transaction(function () use ($plan, $data): SubscriptionPlan {
            $plan->update(collect($data)->except(['features', 'limits'])->all());

            if (array_key_exists('features', $data)) {
                $plan->features()->delete();
                foreach ($data['features'] ?? [] as $feature) {
                    $plan->features()->create([
                        'feature' => $feature['feature'],
                        'enabled' => $feature['enabled'] ?? true,
                    ]);
                }
            }

            if (array_key_exists('limits', $data)) {
                $plan->limits()->delete();
                foreach ($data['limits'] ?? [] as $limit) {
                    $plan->limits()->create($limit);
                }
            }

            return $plan->refresh()->load(['features', 'limits']);
        });
    }

    private function createInvoice(Subscription $subscription, SubscriptionPlan $plan, int $amount, Carbon $periodStart, Carbon $periodEnd, ?SubscriptionCoupon $coupon = null, array $overageItems = [], ?string $interval = null): SubscriptionInvoice
    {
        $interval ??= $subscription->billing_interval;
        $discount = $coupon ? ($coupon->discount_type === 'percent' ? (int) floor($amount * $coupon->discount_amount / 100) : min($coupon->discount_amount, $amount)) : 0;
        $invoice = $subscription->invoices()->create([
            'number' => 'INV-'.Str::upper(Str::random(12)), 'status' => 'open', 'currency' => $plan->currency,
            'subtotal' => $amount, 'discount_amount' => $discount, 'total' => $amount - $discount,
            'period_start' => $periodStart, 'period_end' => $periodEnd, 'due_at' => $periodStart,
        ]);
        $invoice->items()->create([
            'subscription_id' => $subscription->id,
            'description' => $plan->name.' subscription ('.str_replace('_', ' ', $interval).')',
            'quantity' => 1,
            'unit_amount' => $plan->priceFor($interval),
            'total_amount' => $plan->priceFor($interval),
        ]);
        foreach ($overageItems as $item) {
            $invoice->items()->create(['subscription_id' => $subscription->id] + $item);
        }
        $payment = $invoice->payments()->create(['status' => 'pending', 'provider' => 'manual', 'currency' => $invoice->currency, 'amount' => $invoice->total]);
        PlatformTransaction::query()->updateOrCreate(
            ['subscription_payment_id' => $payment->id],
            [
                'tenant_id' => $subscription->tenant_id,
                'subscription_invoice_id' => $invoice->id,
                'type' => 'subscription_payment',
                'amount' => $invoice->total,
                'currency' => $invoice->currency,
                'status' => 'pending',
                'provider' => $payment->provider,
            ],
        );
        if ($invoice->total === 0) {
            $invoice->update(['status' => 'paid', 'paid_at' => now()]);
            $invoice->payments()->where('status', 'pending')->update(['status' => 'succeeded', 'reconciled_at' => now()]);
            PlatformTransaction::query()->where('subscription_payment_id', $payment->id)->update(['status' => 'succeeded', 'occurred_at' => now()]);
            $subscription->update(['status' => 'active', 'trial_ends_at' => null, 'current_period_start' => $periodStart, 'current_period_end' => $periodEnd, 'grace_ends_at' => null]);
        }

        return $invoice;
    }

    private function resolveCoupon(string $code): SubscriptionCoupon
    {
        $coupon = SubscriptionCoupon::query()->whereLike('code', Str::lower($code))->lockForUpdate()->first();
        abort_unless($coupon && $coupon->is_active && (! $coupon->starts_at || $coupon->starts_at <= now()) && (! $coupon->expires_at || $coupon->expires_at > now()) && (! $coupon->max_redemptions || $coupon->redemptions < $coupon->max_redemptions), 422, 'This coupon is invalid or expired.');

        return $coupon;
    }

    private function syncTenantEntitlements(Subscription $subscription, bool $syncPlanLimits = true): void
    {
        $tenant = $subscription->tenant;
        if ($syncPlanLimits) {
            $tenant->forceFill(['limits' => $subscription->plan->limits->pluck('quantity', 'metric')->all()])->save();
        }
        $planFeatures = $subscription->plan->features->keyBy('feature');
        foreach ($tenant->features()->withoutGlobalScope(TenantScope::class)->get() as $existingFeature) {
            if (! $planFeatures->has($existingFeature->feature)) {
                $existingFeature->update(['enabled' => false]);
            }
        }
        foreach ($subscription->plan->features as $feature) {
            $tenant->features()->withoutGlobalScope(TenantScope::class)->updateOrCreate(['feature' => $feature->feature], ['enabled' => $feature->enabled]);
        }
    }

    private function allowsMeteredOverage(Tenant $tenant, string $metric): bool
    {
        $subscription = Subscription::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->whereIn('status', ['trialing', 'active', 'grace_period'])->with('plan.limits')->latest()->first();

        return $subscription?->plan->limits->firstWhere('metric', $metric)?->overage_unit_amount !== null;
    }

    /**
     * @return array{0: int, 1: array<int, array{description: string, quantity: int, unit_amount: int, total_amount: int}>}
     */
    private function calculateOverages(Tenant $tenant, SubscriptionPlan $plan): array
    {
        $schoolIds = School::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->pluck('id');
        $usage = [
            'students' => Student::withoutGlobalScope(TenantScope::class)->whereIn('school_id', $schoolIds)->count(),
            'branches' => Branch::withoutGlobalScope(TenantScope::class)->whereIn('school_id', $schoolIds)->count(),
            'users' => User::withoutGlobalScope(TenantScope::class)->whereIn('school_id', $schoolIds)->count(),
        ];
        $total = 0;
        $items = [];
        foreach ($plan->limits as $limit) {
            $overage = max(0, ($usage[$limit->metric] ?? 0) - $limit->quantity);
            if ($overage === 0 || $limit->overage_unit_amount === null) {
                continue;
            }
            $lineTotal = $overage * $limit->overage_unit_amount;
            $total += $lineTotal;
            $items[] = [
                'description' => ucfirst($limit->metric).' usage overage',
                'quantity' => $overage,
                'unit_amount' => $limit->overage_unit_amount,
                'total_amount' => $lineTotal,
            ];
        }

        return [$total, $items];
    }

    private function periodEnd(Carbon $start, string $interval): Carbon
    {
        return $interval === 'annual' ? $start->copy()->addYear() : $start->copy()->addMonth();
    }
}
