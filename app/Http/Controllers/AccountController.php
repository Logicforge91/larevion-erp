<?php

namespace App\Http\Controllers;

use App\Auth\AuthenticationException;
use App\Auth\MfaChallengeService;
use App\Auth\RegistrationService;
use App\Auth\SessionTokenService;
use App\Auth\TenantResolutionService;
use App\Auth\UnifiedAuthenticator;
use App\Auth\WorkspaceResolver;
use App\Http\Requests\Account\AcceptInvitationRequest;
use App\Http\Requests\Account\AuthenticateRequest;
use App\Http\Requests\Account\RegisterRequest;
use App\Http\Requests\Account\RegisterSchoolRequest;
use App\Http\Requests\Account\ResetPasswordRequest;
use App\Http\Requests\Account\RevokeSessionRequest;
use App\Http\Requests\Account\SendPasswordResetRequest;
use App\Http\Requests\Account\SubscribeRequest;
use App\Http\Requests\Account\SwitchTenantRequest;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdatePreferencesRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Http\Requests\Account\VerifyOtpRequest;
use App\Http\Requests\Account\VerifyRecoveryCodeRequest;
use App\Models\NotificationDeliveryLog;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\AuthenticationAuditService;
use App\Services\InvitationService;
use App\Services\NotificationCenterService;
use App\Services\PasswordResetService;
use App\Services\PermissionService;
use App\Services\SchoolOnboardingService;
use App\Services\SubscriptionService;
use App\Support\DashboardShell;
use App\Support\PortalNavigation;
use App\Support\TenantContext;
use App\Support\WorkspaceRegistry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AccountController extends Controller
{
    public function __construct(
        private readonly DashboardShell $shell,
        private readonly PortalNavigation $portalNavigation,
    ) {}

    public function loginForm(Request $request, ?string $module = null): View
    {
        $routeModule = $module ?? $request->route('module');
        $modules = WorkspaceRegistry::all();
        abort_unless($routeModule === null || isset($modules[$routeModule]), 404);

        $queryModule = $request->query('module');
        $hint = $routeModule ?? (is_string($queryModule) && isset($modules[$queryModule]) ? $queryModule : null);

        return view('auth.index', [
            'mode' => 'login',
            'modules' => $modules,
            'registrationModules' => WorkspaceRegistry::publicRegistrationWorkspaces(),
            'module' => $hint,
            'selectedModule' => $hint ? ($modules[$hint] ?? null) : null,
        ]);
    }

    public function registerForm(Request $request, ?string $module = null): View
    {
        $modules = WorkspaceRegistry::all();
        $routeModule = $module ?? $request->route('module');
        abort_unless($routeModule === null || isset($modules[$routeModule]), 404);

        $queryModule = $request->query('module');
        $hint = $routeModule ?? (is_string($queryModule) && isset($modules[$queryModule]) ? $queryModule : null);

        return view('auth.index', [
            'mode' => 'register',
            'modules' => $modules,
            'registrationModules' => WorkspaceRegistry::publicRegistrationWorkspaces(),
            'module' => $hint,
            'selectedModule' => $hint ? ($modules[$hint] ?? null) : null,
            'invitationOnly' => $hint !== null && $hint !== 'vendor',
        ]);
    }

    public function register(RegisterRequest $request, RegistrationService $registration, SessionTokenService $sessions): RedirectResponse
    {
        $vendor = $request->validated();

        if (($vendor['module'] ?? null) !== 'vendor' && $request->query('module') !== 'vendor') {
            abort(403, 'Ask your administrator for an invitation to this workspace.');
        }

        $user = $registration->registerVendor($vendor);
        $sessions->establishWebSession($request, $user);

        return redirect()->to(WorkspaceRegistry::dashboardUrl('vendor'))->with('status', 'Your vendor workspace is ready.');
    }

    public function registerSchoolForm(): View
    {
        return view('auth.school-register', [
            'plans' => SubscriptionPlan::query()->where('is_active', true)->orderBy('monthly_price')->get(),
        ]);
    }

    public function registerSchool(RegisterSchoolRequest $request, SchoolOnboardingService $onboarding): RedirectResponse
    {
        $documents = [];
        foreach ((array) $request->input('documents', []) as $index => $document) {
            $file = $request->file("documents.{$index}.file");
            if (! $file) {
                continue;
            }
            $documents[] = [
                'type' => $document['type'] ?? 'registration',
                'file' => $file,
            ];
        }
        $request->merge(['documents' => $documents]);

        $data = $request->validated();

        $school = $onboarding->register($data);

        $status = 'School application submitted for review. We will email the school owner after approval.';
        $requestedSlug = Str::slug($data['slug'] ?? '');
        if ($requestedSlug !== '' && $requestedSlug !== $school->slug) {
            $status .= " The requested address ({$requestedSlug}) was already taken, so your school address is {$school->slug}.";
        }

        return redirect()->route('login')->with('status', $status);
    }

    public function acceptInvitationForm(Request $request, InvitationService $invitations): View
    {
        $token = (string) $request->query('token', '');

        return view('auth.accept-invitation', [
            'token' => $token,
            'invitedRole' => $token !== '' ? $invitations->roleForToken($token) : null,
        ]);
    }

    public function acceptInvitation(AcceptInvitationRequest $request, InvitationService $invitations, SessionTokenService $sessions, WorkspaceResolver $workspaces): RedirectResponse
    {
        $data = $request->validated();

        try {
            $user = $invitations->accept($data['invitation_token'], $data['name'], $data['password']);
        } catch (HttpException $exception) {
            throw ValidationException::withMessages(['invitation_token' => $exception->getMessage()]);
        }

        $sessions->establishWebSession($request, $user);

        return $this->redirectAfterAuth($request, $user, $workspaces);
    }

    public function authenticate(AuthenticateRequest $request, UnifiedAuthenticator $authenticator, WorkspaceResolver $workspaces): RedirectResponse
    {
        $credentials = $request->validated();

        $hint = $credentials['module'] ?? null;
        $hint = ($hint === null || $hint === 'auto') ? null : $hint;

        try {
            $result = $authenticator->attempt(
                $request,
                $credentials['login'] ?? $credentials['email'],
                $credentials['password'],
                $credentials['school_slug'] ?? null,
                moduleHint: $hint,
                remember: $request->boolean('remember'),
            );
        } catch (AuthenticationException $exception) {
            throw ValidationException::withMessages([$exception->field() => $exception->getMessage()]);
        }

        if ($result['mfa_required']) {
            return redirect()->to(route('auth.challenge', [], false));
        }

        return $this->redirectAfterAuth($request, $result['user'], $workspaces);
    }

    public function challenge(): View|RedirectResponse
    {
        if (! session()->has('auth.pending_user_id')) {
            return redirect()->route('login')->with('warning', 'Your sign-in request has expired. Please sign in again.');
        }

        return view('auth.challenge');
    }

    public function verifyOtp(VerifyOtpRequest $request, UnifiedAuthenticator $authenticator, WorkspaceResolver $workspaces): RedirectResponse
    {
        $data = $request->validated();
        $remember = (bool) $request->session()->get('auth.pending_remember', false);

        try {
            $result = $authenticator->completeMfaOtp($request, $data['code'], remember: $remember);
        } catch (AuthenticationException $exception) {
            throw ValidationException::withMessages([$exception->field() => $exception->getMessage()]);
        }

        return $this->redirectAfterAuth($request, $result['user'], $workspaces);
    }

    public function verifyRecoveryCode(VerifyRecoveryCodeRequest $request, UnifiedAuthenticator $authenticator, WorkspaceResolver $workspaces): RedirectResponse
    {
        $data = $request->validated();
        $remember = (bool) $request->session()->get('auth.pending_remember', false);

        try {
            $result = $authenticator->completeMfaRecoveryCode($request, $data['recovery_code'], remember: $remember);
        } catch (AuthenticationException $exception) {
            throw ValidationException::withMessages([$exception->field() => $exception->getMessage()]);
        }

        return $this->redirectAfterAuth($request, $result['user'], $workspaces);
    }

    public function forgotPasswordForm(): View
    {
        return view('auth.password', ['mode' => 'forgot']);
    }

    public function sendPasswordResetLink(SendPasswordResetRequest $request, PasswordResetService $passwords): RedirectResponse
    {
        $data = $request->validated();
        $passwords->send($data['email']);

        return back()->with('status', 'If an account matches that email, a password reset link will be sent.');
    }

    public function resetPasswordForm(string $token): View
    {
        return view('auth.password', ['mode' => 'reset', 'token' => $token, 'email' => request()->query('email')]);
    }

    public function resetPassword(ResetPasswordRequest $request, PasswordResetService $passwords): RedirectResponse
    {
        $data = $request->validated();
        $status = $passwords->reset($data);

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect()->route('login')->with('status', 'Your password has been reset. You can now sign in.');
    }

    public function profile(Request $request): View
    {
        return $this->accountView($request, 'account.profile');
    }

    public function security(Request $request, SessionTokenService $sessions): View
    {
        return $this->accountView($request, 'account.security', [
            'accessSessions' => $sessions->forUser($request->user()),
        ]);
    }

    public function enableMfa(Request $request, MfaChallengeService $mfa): RedirectResponse
    {
        $user = $request->user();
        if ($user->mfa_enabled) {
            return back()->with('status', 'Two-factor authentication is already enabled.');
        }

        $codes = $mfa->enable($user);

        return back()->with('status', 'Two-factor authentication enabled. Save your recovery codes now — they are shown only once.')->with('mfa_recovery_codes', $codes);
    }

    public function revokeSession(RevokeSessionRequest $request, SessionTokenService $sessions): RedirectResponse
    {
        $data = $request->validated();
        $sessions->revoke($request->user(), $data['session_id']);

        return back()->with('status', 'Session signed out.');
    }

    public function revokeOtherSessions(Request $request, SessionTokenService $sessions): RedirectResponse
    {
        $tokenId = $request->session()->get('api_token_id');
        $sessions->revokeOthers($request->user(), $request->session()->getId(), $tokenId ? (int) $tokenId : null);

        return back()->with('status', 'All other sessions have been signed out.');
    }

    public function updatePassword(UpdatePasswordRequest $request, AuthenticationAuditService $audit, SessionTokenService $sessions): RedirectResponse
    {
        $data = $request->validated();

        $user = $request->user();
        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();
        $audit->record('password.updated', $user, $request);

        $tokenId = $request->session()->get('api_token_id');
        $sessions->revokeOthers($user, $request->session()->getId(), $tokenId ? (int) $tokenId : null);
        $request->session()->regenerate();

        return back()->with('status', 'Password updated successfully. Other sessions have been signed out.');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return back()->with('status', 'A verification link has been sent to your email address.');
    }

    public function emailVerificationNotice(Request $request): View
    {
        return view('auth.verify-notice', ['user' => $request->user()]);
    }

    public function workspaces(Request $request): View
    {
        $memberships = TenantMembership::query()
            ->withoutGlobalScope(TenantScope::class)
            ->with('tenant')
            ->where('user_id', $request->user()->id)
            ->orderBy('tenant_id')
            ->get();

        return $this->accountView($request, 'account.workspaces', [
            'memberships' => $memberships,
            'currentTenant' => app(TenantContext::class)->get(),
        ]);
    }

    public function notifications(Request $request): View
    {
        $user = $request->user();
        $status = $request->string('status')->toString();
        $notifications = $user->notifications()->latest();

        if ($status === 'unread') {
            $notifications->whereNull('read_at');
        } elseif ($status === 'read') {
            $notifications->whereNotNull('read_at');
        }

        return $this->accountView($request, 'account.notifications', [
            'notifications' => $notifications->paginate(20)->withQueryString(),
            'unreadCount' => $user->unreadNotifications()->count(),
            'notificationStatus' => $status,
            'deliveryLogs' => $this->notificationDeliveryLogs($user),
        ]);
    }

    /**
     * @return Collection<int, NotificationDeliveryLog>
     */
    private function notificationDeliveryLogs(User $user): Collection
    {
        $query = NotificationDeliveryLog::query()->where('user_id', $user->getKey());
        if (app(TenantContext::class)->id() === null) {
            $query = NotificationDeliveryLog::query()
                ->withoutGlobalScopes()
                ->whereNull('tenant_id')
                ->where('user_id', $user->getKey());
        }

        return $query->latest()->limit(12)->get();
    }

    public function markNotificationRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return back()->with('status', 'Notification marked as read.');
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'All notifications marked as read.');
    }

    public function markNotificationUnread(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->forceFill(['read_at' => null])->save();

        return back()->with('status', 'Notification marked as unread.');
    }

    public function preferences(Request $request, NotificationCenterService $notifications): View
    {
        $preferences = array_merge([
            'theme' => 'light',
            'locale' => 'en',
            'email_notifications' => true,
        ], $request->user()->preferences ?? []);

        return $this->accountView($request, 'account.preferences', [
            'preferences' => $preferences,
            'notificationPreferences' => $notifications->preferencesFor($request->user()),
            'notificationChannels' => $notifications->channels(),
            'notificationCategories' => $notifications->categories(),
        ]);
    }

    public function updatePreferences(UpdatePreferencesRequest $request, NotificationCenterService $notifications): RedirectResponse
    {
        $data = $request->validated();

        $user = $request->user();
        $preferences = array_merge($user->preferences ?? [], [
            'theme' => $data['theme'] ?? data_get($user->preferences, 'theme', 'light'),
            'locale' => $data['locale'] ?? data_get($user->preferences, 'locale', 'en'),
            'email_notifications' => array_key_exists('email_notifications', $data)
                ? $request->boolean('email_notifications')
                : (array_key_exists('navigation', $data) ? data_get($user->preferences, 'email_notifications', true) : false),
        ]);

        if (array_key_exists('navigation', $data)) {
            $preferences = $this->navigationPreferences($preferences, $data['navigation']);
        }

        $user->preferences = $preferences;
        $user->save();
        if (array_key_exists('notification_preferences', $data)) {
            $notifications->updatePreferences($user, $data['notification_preferences']);
        }

        return back()->with('status', 'Preferences updated successfully.');
    }

    public function updateNavigationPreferences(UpdatePreferencesRequest $request): JsonResponse
    {
        $user = $request->user();
        $navigation = $request->validated('navigation');
        $preferences = $this->navigationPreferences($user->preferences ?? [], $navigation);
        $user->forceFill(['preferences' => $preferences])->save();

        return response()->json([
            'data' => $preferences['navigation'][(string) $navigation['workspace']],
            'message' => 'Navigation preferences updated successfully.',
        ]);
    }

    public function subscription(Request $request, SubscriptionService $subscriptions, TenantResolutionService $tenants): View
    {
        $tenant = $this->tenantForUser($request->user(), $tenants);

        return $this->accountView($request, 'account.subscription', [
            'plans' => $subscriptions->plans(),
            'current' => $tenant ? $subscriptions->current($tenant) : null,
            'invoices' => $tenant ? SubscriptionInvoice::query()
                ->whereHas('subscription', fn ($query) => $query->where('tenant_id', $tenant->id))
                ->latest()
                ->limit(10)
                ->get() : collect(),
            'canManage' => $tenant !== null && $this->canManageSubscription($request->user(), $tenant),
        ]);
    }

    /** @param array<string, mixed> $data */
    private function accountView(Request $request, string $view, array $data = []): View
    {
        /** @var User $user */
        $user = $request->user();
        $workspaceKey = WorkspaceRegistry::edunexaKeyForRole($user->role) ?? ($user->role === 'vendor' ? 'vendor' : null);
        $workspace = WorkspaceRegistry::edunexaWorkspace($workspaceKey)
            ?? (is_string($workspaceKey) ? (WorkspaceRegistry::all()[$workspaceKey] ?? null) : null)
            ?? WorkspaceRegistry::edunexaWorkspace('platform');
        $groups = [];
        $nav = [];
        $quickActions = [];

        if ($workspaceKey === 'platform') {
            try {
                $groups = $this->portalNavigation->groups('platform_menu', $request);
            } catch (\Throwable) {
                $groups = [];
            }
        } elseif (is_array($workspace)) {
            ['nav' => $nav, 'quickActions' => $quickActions] = WorkspaceRegistry::navigation($workspace, $request);
        }

        $accountShell = [
            'workspace' => $workspace,
            'workspaceKey' => $workspaceKey,
            'groups' => $groups,
            'nav' => $nav,
            'quickActions' => $quickActions,
            'activeKey' => $request->routeIs('account.profile', 'account.security', 'account.notifications', 'account.preferences', 'account.workspaces', 'account.subscription')
                ? 'profile-security'
                : null,
            'brand' => ['name' => 'EduNexa', 'accent' => '', 'descriptor' => 'School ERP', 'icon' => 'school'],
            'userRoleLabel' => $workspace['short'] ?? 'Account',
            'showLogout' => true,
            'ariaLabel' => ($workspace['label'] ?? 'Workspace').' navigation',
            'breadcrumbs' => [
                ['label' => 'EduNexa', 'href' => WorkspaceRegistry::dashboardUrlForUser($user)],
                ['label' => $workspace['label'] ?? 'Workspace', 'href' => WorkspaceRegistry::dashboardUrlForUser($user)],
                ['label' => 'Account'],
            ],
        ];
        if ($workspaceKey === 'platform') {
            $accountShell['school'] = null;
            $accountShell['resolveSchool'] = false;
        }

        return view($view, [
            'shell' => DashboardShell::flatten($this->shell->build($request, $accountShell)),
            'user' => $user,
            ...$data,
        ]);
    }

    /**
     * @param  array<string, mixed>  $preferences
     * @param  array<string, mixed>  $navigation
     * @return array<string, mixed>
     */
    private function navigationPreferences(array $preferences, array $navigation): array
    {
        $workspace = (string) ($navigation['workspace'] ?? '');
        $preferences['navigation'][$workspace] = [
            'pinned' => array_values(array_unique(array_filter($navigation['pinned'] ?? [], 'is_string'))),
            'hidden' => array_values(array_unique(array_filter($navigation['hidden'] ?? [], 'is_string'))),
        ];

        return $preferences;
    }

    public function subscribe(SubscribeRequest $request, SubscriptionService $subscriptions, TenantResolutionService $tenants): RedirectResponse
    {
        $tenant = $this->tenantForUser($request->user(), $tenants);
        abort_unless($tenant, 404, 'No school workspace is assigned to this account.');
        abort_unless($this->canManageSubscription($request->user(), $tenant), 403, 'Only a school owner can manage the subscription.');

        $data = $request->validated();

        $school = School::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->whereKey($request->user()->school_id)->first()
            ?? School::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->sole();

        $subscriptions->subscribe($tenant, $school, SubscriptionPlan::query()->findOrFail($data['plan_id']), $data['interval'], $data['coupon'] ?? null);

        return back()->with('status', 'Checkout completed. Your subscription invoice is ready to pay.');
    }

    private function schoolForUser(User $user): ?School
    {
        return $user->school_id
            ? School::withoutGlobalScope(TenantScope::class)->find($user->school_id)
            : null;
    }

    private function tenantForUser(User $user, TenantResolutionService $tenants): ?Tenant
    {
        $tenantId = $tenants->tenantIdForUser($user);

        return $tenantId ? Tenant::query()->find($tenantId) : null;
    }

    private function canManageSubscription(User $user, Tenant $tenant): bool
    {
        return app(PermissionService::class)->hasPlatformAccess($user)
            || TenantMembership::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('user_id', $user->id)
                ->whereIn('role', ['school_admin', 'school_owner', 'owner'])
                ->where('status', 'active')
                ->exists();
    }

    public function updateProfile(UpdateProfileRequest $request, AuthenticationAuditService $audit): RedirectResponse
    {
        $data = $request->validated();

        $user = $request->user();
        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null])->save();
        $audit->record('profile.updated', $user, $request, ['fields' => ['name', 'email', 'phone']]);

        return back()->with('status', 'Profile updated successfully.');
    }

    public function switchTenant(SwitchTenantRequest $request, TenantResolutionService $tenants): RedirectResponse
    {
        $data = $request->validated();
        $tenants->switchTenant($request, Tenant::query()->findOrFail($data['tenant_id']));

        return redirect()->back(fallback: WorkspaceRegistry::dashboardUrlForUser($request->user()))->with('status', 'Workspace switched.');
    }

    public function logout(Request $request, SessionTokenService $sessions, WorkspaceResolver $workspaces): RedirectResponse
    {
        $role = $request->user()?->role;
        $sessions->logout($request);

        return redirect()->to($workspaces->loginUrlForRole($role))->with('status', 'You have been signed out.');
    }

    private function redirectAfterAuth(Request $request, User $user, WorkspaceResolver $workspaces): RedirectResponse
    {
        $intended = $request->query('intended', $request->session()->pull('url.intended'));
        $intendedPath = is_string($intended) ? parse_url($intended, PHP_URL_PATH) : null;
        $intendedHost = is_string($intended) ? parse_url($intended, PHP_URL_HOST) : null;
        if (
            is_string($intendedPath)
            && str_starts_with($intendedPath, '/')
            && ! str_starts_with($intendedPath, '//')
            && ! str_contains($intendedPath, '\\')
            && (! $intendedHost || $intendedHost === $request->getHost())
            && $workspaces->userCanAccessPath($user, $intendedPath)
        ) {
            $query = parse_url($intended, PHP_URL_QUERY);
            parse_str(is_string($query) ? $query : '', $queryValues);

            $workspaceValue = null;
            if ($intendedPath === '/dashboard' && (! isset($queryValues['workspace']) || $queryValues['workspace'] === '')) {
                $workspaceValue = WorkspaceRegistry::workspaceKeyForUser($user);
            } elseif (preg_match('#^/dashboard/([a-z_]+)$#', $intendedPath, $matches) === 1
                && in_array($matches[1], WorkspaceRegistry::edunexaKeys(), true)) {
                $intendedPath = '/dashboard';
                $workspaceValue = $matches[1];
            }
            if ($workspaceValue !== null) {
                unset($queryValues['workspace']);
                $queryValues = ['workspace' => $workspaceValue, ...$queryValues];
            }

            $queryValues = array_filter($queryValues, fn ($value): bool => $value !== null);
            $canonicalQuery = http_build_query($queryValues);

            return redirect($intendedPath.($canonicalQuery !== '' ? '?'.$canonicalQuery : ''));
        }

        return redirect($workspaces->destinationFor($user));
    }
}
