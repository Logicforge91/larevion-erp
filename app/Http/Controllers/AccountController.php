<?php

namespace App\Http\Controllers;

use App\Auth\AuthenticationException;
use App\Auth\MfaChallengeService;
use App\Auth\RegistrationService;
use App\Auth\SessionTokenService;
use App\Auth\TenantResolutionService;
use App\Auth\UnifiedAuthenticator;
use App\Auth\WorkspaceResolver;
use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\AuthenticationAuditService;
use App\Services\InvitationService;
use App\Services\PasswordResetService;
use App\Services\PermissionService;
use App\Services\SchoolOnboardingService;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Thin web adapter over the unified App\Auth module: the canonical
 * `/login` entry for every role. The requested workspace is a hint used
 * only to preselect the form; after authentication the user's role
 * resolves the workspace (WorkspaceResolver).
 */
class AccountController extends Controller
{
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

    public function register(Request $request, RegistrationService $registration, SessionTokenService $sessions): RedirectResponse
    {
        $moduleKeys = array_keys(WorkspaceRegistry::all());
        $data = $request->validate([
            'module' => ['nullable', Rule::in($moduleKeys)],
        ]);

        if (($data['module'] ?? null) !== 'vendor' && $request->query('module') !== 'vendor') {
            abort(403, 'Ask your administrator for an invitation to this workspace.');
        }

        $vendor = $request->validate([
            'business_name' => ['required', 'string', 'max:180'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)->letters()->numbers()],
            'terms' => ['accepted'],
        ]);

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

    public function registerSchool(Request $request, SchoolOnboardingService $onboarding): RedirectResponse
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

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'timezone' => ['nullable', 'timezone'],
            'currency' => ['nullable', 'string', 'size:3'],
            'plan_id' => ['nullable', 'integer', Rule::exists('subscription_plans', 'id')->where('is_active', true)],
            'owner_name' => ['required', 'string', 'max:150'],
            'owner_email' => ['required', 'email', 'max:255'],
            'owner_phone' => ['nullable', 'string', 'max:40'],
            'documents' => ['required', 'array', 'min:1', 'max:10'],
            'documents.*.type' => ['required', 'string', 'max:80', 'in:registration,ownership,tax,accreditation,address_proof'],
            'documents.*.file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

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

    public function acceptInvitation(Request $request, InvitationService $invitations, SessionTokenService $sessions, WorkspaceResolver $workspaces): RedirectResponse
    {
        $data = $request->validate([
            'invitation_token' => ['required', 'string'],
            'name' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(12)->letters()->numbers()],
        ]);

        try {
            $user = $invitations->accept($data['invitation_token'], $data['name'], $data['password']);
        } catch (HttpException $exception) {
            throw ValidationException::withMessages(['invitation_token' => $exception->getMessage()]);
        }

        $sessions->establishWebSession($request, $user);

        return $this->redirectAfterAuth($request, $user, $workspaces);
    }

    public function authenticate(Request $request, UnifiedAuthenticator $authenticator, WorkspaceResolver $workspaces): RedirectResponse
    {
        $moduleKeys = array_keys(WorkspaceRegistry::all());
        $credentials = $request->validate([
            'login' => ['required_without:email', 'string', 'max:255'],
            'email' => ['required_without:login', 'nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'school_slug' => ['nullable', 'string', 'max:150'],
            'module' => ['nullable', Rule::in(array_merge(['auto'], $moduleKeys))],
        ]);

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

    public function challenge(): View
    {
        abort_unless(session()->has('auth.pending_user_id'), 403, 'Your sign-in request has expired.');

        return view('auth.challenge');
    }

    public function verifyOtp(Request $request, UnifiedAuthenticator $authenticator, WorkspaceResolver $workspaces): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $remember = (bool) $request->session()->get('auth.pending_remember', false);

        try {
            $result = $authenticator->completeMfaOtp($request, $data['code'], remember: $remember);
        } catch (AuthenticationException $exception) {
            throw ValidationException::withMessages([$exception->field() => $exception->getMessage()]);
        }

        return $this->redirectAfterAuth($request, $result['user'], $workspaces);
    }

    public function verifyRecoveryCode(Request $request, UnifiedAuthenticator $authenticator, WorkspaceResolver $workspaces): RedirectResponse
    {
        $data = $request->validate(['recovery_code' => ['required', 'string', 'max:64']]);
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

    public function sendPasswordResetLink(Request $request, PasswordResetService $passwords): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $passwords->send($data['email']);

        return back()->with('status', 'If an account matches that email, a password reset link will be sent.');
    }

    public function resetPasswordForm(string $token): View
    {
        return view('auth.password', ['mode' => 'reset', 'token' => $token, 'email' => request()->query('email')]);
    }

    public function resetPassword(Request $request, PasswordResetService $passwords): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(12)->letters()->numbers()],
        ]);
        $status = $passwords->reset($data);

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect()->route('login')->with('status', 'Your password has been reset. You can now sign in.');
    }

    public function profile(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function security(Request $request, SessionTokenService $sessions): View
    {
        return view('account.security', [
            'user' => $request->user(),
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

    public function revokeSession(Request $request, SessionTokenService $sessions): RedirectResponse
    {
        $data = $request->validate(['session_id' => ['required', 'string', 'max:255']]);
        $sessions->revoke($request->user(), $data['session_id']);

        return back()->with('status', 'Session signed out.');
    }

    public function revokeOtherSessions(Request $request, SessionTokenService $sessions): RedirectResponse
    {
        $tokenId = $request->session()->get('api_token_id');
        $sessions->revokeOthers($request->user(), $request->session()->getId(), $tokenId ? (int) $tokenId : null);

        return back()->with('status', 'All other sessions have been signed out.');
    }

    public function updatePassword(Request $request, AuthenticationAuditService $audit, SessionTokenService $sessions): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)->letters()->numbers()],
        ]);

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

        return view('account.workspaces', [
            'memberships' => $memberships,
            'currentTenant' => app(TenantContext::class)->get(),
        ]);
    }

    public function notifications(Request $request): View
    {
        $user = $request->user();

        return view('account.notifications', [
            'notifications' => $user->notifications()->latest()->paginate(20),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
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

    public function preferences(Request $request): View
    {
        $preferences = array_merge([
            'theme' => 'light',
            'locale' => 'en',
            'email_notifications' => true,
        ], $request->user()->preferences ?? []);

        return view('account.preferences', ['preferences' => $preferences]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $request->validate([
            'theme' => ['nullable', Rule::in(['light', 'dark'])],
            'locale' => ['nullable', Rule::in(['en', 'hi'])],
        ]);

        $user = $request->user();
        $user->preferences = array_merge($user->preferences ?? [], [
            'theme' => $request->input('theme', 'light'),
            'locale' => $request->input('locale', 'en'),
            'email_notifications' => $request->boolean('email_notifications'),
        ]);
        $user->save();

        return back()->with('status', 'Preferences updated successfully.');
    }

    public function schoolSetup(Request $request): View
    {
        abort_unless(in_array($request->user()->role, ['school_owner', 'school_admin', 'super_admin'], true), 403, 'School setup is available to school owners and administrators.');

        $school = $this->schoolForUser($request->user());
        abort_unless($school, 404, 'No school workspace is assigned to this account.');

        $checklist = [
            'School profile details' => filled($school->email) && filled($school->phone) && filled($school->address),
            'Campus or branch created' => Branch::withoutGlobalScope(TenantScope::class)->where('school_id', $school->id)->exists(),
            'Academic year configured' => AcademicYear::withoutGlobalScope(TenantScope::class)->where('school_id', $school->id)->exists(),
            'Team members added' => TenantMembership::withoutGlobalScope(TenantScope::class)->where('tenant_id', $school->tenant_id)->count() > 1,
            'Subscription started' => $school->tenant_id !== null && app(SubscriptionService::class)->current(Tenant::query()->findOrFail($school->tenant_id)) !== null,
        ];

        return view('account.school-setup', [
            'school' => $school,
            'checklist' => $checklist,
        ]);
    }

    public function updateSchoolSetup(Request $request): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['school_owner', 'school_admin', 'super_admin'], true), 403, 'School setup is available to school owners and administrators.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
            'timezone' => ['nullable', 'timezone'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        $school = $this->schoolForUser($request->user());
        abort_unless($school, 404, 'No school workspace is assigned to this account.');

        $school->forceFill([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'timezone' => $data['timezone'] ?? $school->timezone,
            'currency' => $data['currency'] ?? $school->currency,
        ])->save();

        return back()->with('status', 'School setup updated successfully.');
    }

    public function subscription(Request $request, SubscriptionService $subscriptions, TenantResolutionService $tenants): View
    {
        $tenant = $this->tenantForUser($request->user(), $tenants);

        return view('account.subscription', [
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

    public function subscribe(Request $request, SubscriptionService $subscriptions, TenantResolutionService $tenants): RedirectResponse
    {
        $tenant = $this->tenantForUser($request->user(), $tenants);
        abort_unless($tenant, 404, 'No school workspace is assigned to this account.');
        abort_unless($this->canManageSubscription($request->user(), $tenant), 403, 'Only a school owner can manage the subscription.');

        $data = $request->validate(['plan_id' => ['required', 'integer', 'exists:subscription_plans,id'], 'interval' => ['required', 'in:monthly,annual'], 'coupon' => ['nullable', 'string', 'max:60']]);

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

    public function updateProfile(Request $request, AuthenticationAuditService $audit): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'current_password' => ['required', 'current_password'],
        ]);
        $user->fill(['name' => $data['name'], 'email' => $data['email']])->save();
        $audit->record('profile.updated', $user, $request, ['fields' => ['name', 'email']]);

        return back()->with('status', 'Profile updated successfully.');
    }

    public function switchTenant(Request $request, TenantResolutionService $tenants): RedirectResponse
    {
        $data = $request->validate(['tenant_id' => ['required', 'integer', 'exists:tenants,id']]);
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

            // Canonicalise dashboard landings to the query-parameter
            // form: bare /dashboard gains the user's own workspace and
            // the legacy /dashboard/{workspace} segment becomes
            // ?workspace=..., preserving every other query value.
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
