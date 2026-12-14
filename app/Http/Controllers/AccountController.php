<?php

namespace App\Http\Controllers;

use App\Auth\AuthenticationException;
use App\Auth\RegistrationService;
use App\Auth\SessionTokenService;
use App\Auth\TenantResolutionService;
use App\Auth\UnifiedAuthenticator;
use App\Auth\WorkspaceResolver;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthenticationAuditService;
use App\Services\PasswordResetService;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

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
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
            'terms' => ['accepted'],
        ]);

        $user = $registration->registerVendor($vendor);
        $sessions->establishWebSession($request, $user);

        return redirect()->route('vendor.dashboard')->with('status', 'Your vendor workspace is ready.');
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
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $status = $passwords->reset($data);

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect()->route('login')->with('status', 'Your password has been reset. You can now sign in.');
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

        return redirect()->back(fallback: '/dashboard')->with('status', 'Workspace switched.');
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

            return redirect($intendedPath.($query ? '?'.$query : ''));
        }

        return redirect($workspaces->destinationFor($user));
    }
}
