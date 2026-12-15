<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CommissionRule;
use App\Models\FeatureFlag;
use App\Models\PlatformTransaction;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\Vendor;
use App\Services\PlatformAuditService;
use App\Services\SchoolApprovalService;
use App\Services\SubscriptionService;
use App\Services\TenantService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlatformAdminController extends Controller
{
    use RespondsWithApi;

    public function dashboard(): JsonResponse
    {
        $activeSubscriptions = Subscription::withoutGlobalScope(TenantScope::class)->whereIn('status', ['trialing', 'active', 'grace_period']);

        return response()->json(['data' => [
            'schools' => [
                'total' => School::withoutGlobalScope(TenantScope::class)->count(),
                'pending' => School::withoutGlobalScope(TenantScope::class)->where('status', 'pending')->count(),
                'active' => School::withoutGlobalScope(TenantScope::class)->where('status', 'active')->count(),
                'suspended' => School::withoutGlobalScope(TenantScope::class)->where('status', 'suspended')->count(),
            ],
            'tenants' => [
                'total' => Tenant::query()->count(),
                'active' => Tenant::query()->where('status', 'active')->count(),
                'suspended' => Tenant::query()->where('status', 'suspended')->count(),
            ],
            'users' => DB::table('users')->count(),
            'students' => DB::table('students')->count(),
            'branches' => DB::table('branches')->count(),
            'vendors' => [
                'total' => Vendor::query()->count(),
                'pending' => Vendor::query()->where('status', 'pending')->count(),
                'active' => Vendor::query()->where('status', 'active')->count(),
            ],
            'subscriptions' => [
                'active' => (clone $activeSubscriptions)->count(),
                'past_due' => Subscription::withoutGlobalScope(TenantScope::class)->where('status', 'past_due')->count(),
                'monthly_recurring_revenue' => (clone $activeSubscriptions)->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.subscription_plan_id')->sum('subscription_plans.monthly_price'),
            ],
            'billing' => [
                'open_invoices' => SubscriptionInvoice::query()->where('status', 'open')->count(),
                'revenue' => PlatformTransaction::query()->where('status', 'succeeded')->sum('amount'),
            ],
            'support' => [
                'open_tickets' => SupportTicket::withoutGlobalScope(TenantScope::class)->whereIn('status', ['open', 'in_progress'])->count(),
            ],
            'recent_schools' => School::withoutGlobalScope(TenantScope::class)->latest()->limit(8)->get(['id', 'name', 'status', 'created_at']),
        ]]);
    }

    public function subscriptions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(['pending_activation', 'incomplete', 'trialing', 'active', 'grace_period', 'past_due', 'canceled'])],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Subscription::withoutGlobalScope(TenantScope::class)->with([
            'plan',
            'tenant',
            'school' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
        ])->latest();
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }
        if (! empty($data['search'])) {
            $search = $data['search'];
            $query->whereHas('school', fn ($schools) => $schools->withoutGlobalScope(TenantScope::class)->where('name', 'like', '%'.$search.'%'));
        }

        return response()->json($query->paginate($data['per_page'] ?? 25));
    }

    public function renewSubscription(Request $request, int $id, SubscriptionService $subscriptions, PlatformAuditService $audit): JsonResponse
    {
        $subscription = Subscription::withoutGlobalScope(TenantScope::class)->with('plan')->findOrFail($id);
        $invoice = $subscriptions->renew($subscription);
        $audit->record($request, 'platform.subscription.renewed', $subscription, ['invoice_id' => $invoice->id]);

        return response()->json(['data' => $invoice->load('payments')]);
    }

    public function subscriptionMaintenance(Request $request, SubscriptionService $subscriptions, PlatformAuditService $audit): JsonResponse
    {
        $expired = $subscriptions->checkExpired();
        $invoices = $subscriptions->generateRecurringInvoices();
        $suspended = $subscriptions->applyGracePeriodPolicy();
        $audit->record($request, 'platform.subscription.maintenance', null, compact('expired', 'invoices', 'suspended'));

        return response()->json(['data' => compact('expired', 'invoices', 'suspended')]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(['open', 'paid', 'void', 'uncollectible'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = SubscriptionInvoice::query()->with([
            'subscription' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class)->with(['plan', 'tenant', 'school' => fn ($school) => $school->withoutGlobalScope(TenantScope::class)]),
            'payments',
        ])->latest();
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }

        return response()->json($query->paginate($data['per_page'] ?? 25));
    }

    public function payments(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(['pending', 'succeeded', 'failed'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = SubscriptionPayment::query()->with(['invoice.subscription' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class)->with(['plan', 'tenant'])])->latest();
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }

        return response()->json($query->paginate($data['per_page'] ?? 25));
    }

    public function transactions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(['pending', 'succeeded', 'failed', 'refunded'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = PlatformTransaction::query()->with([
            'tenant',
            'invoice',
            'recorder' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
        ])->latest('occurred_at');
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }

        return response()->json($query->paginate($data['per_page'] ?? 25));
    }

    public function vendors(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(['pending', 'active', 'rejected', 'suspended'])],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Vendor::query()->withCount(['products', 'schoolAssignments'])->latest();
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }
        if (! empty($data['search'])) {
            $query->where(fn (Builder $vendors) => $vendors->where('business_name', 'like', '%'.$data['search'].'%')->orWhere('email', 'like', '%'.$data['search'].'%'));
        }

        return response()->json($query->paginate($data['per_page'] ?? 25));
    }

    public function verifyVendor(Request $request, int $id, PlatformAuditService $audit): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'rejected', 'suspended'])]]);
        $vendor = Vendor::query()->findOrFail($id);
        $vendor->update(['status' => $data['status']]);
        $audit->record($request, 'platform.vendor.status_changed', $vendor, ['status' => $vendor->status]);

        return response()->json(['data' => $vendor->refresh()]);
    }

    public function featureFlags(Request $request): JsonResponse
    {
        return $this->paginatedQuery(
            FeatureFlag::query(),
            $request,
            ['boolean' => ['is_active'], 'exact' => ['module'], 'search' => ['label', 'key'], 'sortable' => ['sort_order', 'label'], 'default_sort' => 'sort_order'],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storeFeatureFlag(Request $request, PlatformAuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('feature_flags', 'key')],
            'label' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'module' => ['nullable', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'metadata' => ['sometimes', 'array'],
        ]);
        $flag = FeatureFlag::query()->create($data);
        $audit->record($request, 'platform.feature_flag.created', $flag);

        return response()->json(['data' => $flag], 201);
    }

    public function updateFeatureFlag(Request $request, int $id, PlatformAuditService $audit): JsonResponse
    {
        $flag = FeatureFlag::query()->findOrFail($id);
        $data = $request->validate([
            'key' => ['sometimes', 'string', 'max:100', 'alpha_dash', Rule::unique('feature_flags', 'key')->ignore($flag->id)],
            'label' => ['sometimes', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'module' => ['sometimes', 'nullable', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'metadata' => ['sometimes', 'array'],
        ]);
        $flag->update($data);
        $audit->record($request, 'platform.feature_flag.updated', $flag);

        return response()->json(['data' => $flag->refresh()]);
    }

    public function updateTenantFeatures(Request $request, int $tenant, TenantService $tenants, PlatformAuditService $audit): JsonResponse
    {
        $tenantRecord = Tenant::query()->findOrFail($tenant);
        $data = $request->validate([
            'features' => ['required', 'array', 'max:100'],
            'features.*.feature' => ['required', 'string', 'max:100'],
            'features.*.enabled' => ['required', 'boolean'],
        ]);
        $keys = collect($data['features'])->pluck('feature')->unique();
        $knownKeys = FeatureFlag::query()->whereIn('key', $keys)->where('is_active', true)->pluck('key');
        abort_unless($keys->diff($knownKeys)->isEmpty(), 422, 'Every feature must be an active platform feature flag.');
        $tenantRecord = $tenants->update($tenantRecord, ['features' => $data['features']]);
        $audit->record($request, 'platform.tenant.features_updated', $tenantRecord, ['features' => $data['features']]);

        return response()->json(['data' => $tenantRecord->load(['features' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])]);
    }

    public function commissionRules(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', 'nullable', Rule::in(['active', 'inactive'])], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $query = CommissionRule::query()->with('vendor:id,business_name')->orderBy('priority')->latest();
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }

        return response()->json($query->paginate($data['per_page'] ?? 25));
    }

    public function storeCommissionRule(Request $request, PlatformAuditService $audit): JsonResponse
    {
        $rule = CommissionRule::query()->create($this->validatedCommissionRule($request));
        $audit->record($request, 'platform.commission_rule.created', $rule);

        return response()->json(['data' => $rule->load('vendor:id,business_name')], 201);
    }

    public function updateCommissionRule(Request $request, int $id, PlatformAuditService $audit): JsonResponse
    {
        $rule = CommissionRule::query()->findOrFail($id);
        $rule->update($this->validatedCommissionRule($request, false));
        $audit->record($request, 'platform.commission_rule.updated', $rule);

        return response()->json(['data' => $rule->refresh()->load('vendor:id,business_name')]);
    }

    public function destroyCommissionRule(Request $request, int $id, PlatformAuditService $audit): JsonResponse
    {
        $rule = CommissionRule::query()->findOrFail($id);
        $rule->delete();
        $audit->record($request, 'platform.commission_rule.deleted', $rule);

        return response()->json(['message' => 'Commission rule deleted.']);
    }

    public function supportTickets(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(['open', 'in_progress', 'waiting_on_customer', 'resolved', 'closed'])],
            'priority' => ['sometimes', 'nullable', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = SupportTicket::withoutGlobalScope(TenantScope::class)->with([
            'tenant:id,name',
            'school' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class)->select(['id', 'name']),
            'requester' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class)->select(['id', 'name', 'email']),
            'assignee' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class)->select(['id', 'name', 'email']),
        ])->latest();
        foreach (['status', 'priority'] as $filter) {
            if (! empty($data[$filter])) {
                $query->where($filter, $data[$filter]);
            }
        }

        return response()->json($query->paginate($data['per_page'] ?? 25));
    }

    public function storeSupportTicket(Request $request, PlatformAuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'requester_id' => ['nullable', 'integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'category' => ['sometimes', 'string', 'max:60'],
            'priority' => ['sometimes', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'metadata' => ['sometimes', 'array'],
        ]);
        $ticket = SupportTicket::withoutGlobalScope(TenantScope::class)->create($data + ['requester_id' => $data['requester_id'] ?? $request->user()->getKey()]);
        $audit->record($request, 'platform.support_ticket.created', $ticket);

        return response()->json(['data' => $ticket->load([
            'tenant:id,name',
            'school' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
            'requester' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class)->select(['id', 'name', 'email']),
        ])], 201);
    }

    public function updateSupportTicket(Request $request, int $id, PlatformAuditService $audit): JsonResponse
    {
        $ticket = SupportTicket::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $data = $request->validate([
            'assignee_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'priority' => ['sometimes', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'status' => ['sometimes', Rule::in(['open', 'in_progress', 'waiting_on_customer', 'resolved', 'closed'])],
            'metadata' => ['sometimes', 'array'],
        ]);
        if (($data['status'] ?? null) === 'closed') {
            $data['closed_at'] = now();
        } elseif (array_key_exists('status', $data)) {
            $data['closed_at'] = null;
        }
        $ticket->update($data);
        $audit->record($request, 'platform.support_ticket.updated', $ticket, ['changes' => $data]);

        return response()->json(['data' => $ticket->refresh()->load([
            'tenant:id,name',
            'school' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
            'requester' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class)->select(['id', 'name', 'email']),
            'assignee' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class)->select(['id', 'name', 'email']),
        ])]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $data = $request->validate(['action' => ['sometimes', 'nullable', 'string', 'max:100'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $query = AuditLog::withoutGlobalScopes()->with([
            'school' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class)->select(['id', 'name']),
            'user' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class)->select(['id', 'name', 'email']),
        ])->latest();
        if (! empty($data['action'])) {
            $query->where('action', 'like', '%'.$data['action'].'%');
        }

        return response()->json($query->paginate($data['per_page'] ?? 50));
    }

    public function suspendSchool(Request $request, int $id, SchoolApprovalService $approvals, PlatformAuditService $audit): JsonResponse
    {
        $school = School::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $school = $approvals->changeStatus($school, 'suspended');
        $audit->record($request, 'platform.school.suspended', $school);

        return response()->json(['data' => $school]);
    }

    /** @return array<string, mixed> */
    private function validatedCommissionRule(Request $request, bool $required = true): array
    {
        return $request->validate([
            'name' => [$required ? 'required' : 'sometimes', 'string', 'max:150'],
            'vendor_id' => ['sometimes', 'nullable', 'integer', 'exists:vendors,id'],
            'category' => ['sometimes', 'nullable', 'string', 'max:120'],
            'rate' => [$required ? 'required' : 'sometimes', 'numeric', 'min:0', 'max:100'],
            'priority' => ['sometimes', 'integer', 'min:0', 'max:10000'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date', 'after:starts_at'],
            'metadata' => ['sometimes', 'array'],
        ]);
    }
}
