<?php

namespace App\Http\Controllers;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Services\AuthenticationAuditService;
use App\Services\AuthService;
use App\Services\LoginAction;
use App\Services\MfaService;
use App\Services\OtpService;
use App\Services\PasswordResetService;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AccountController extends Controller
{
    public function loginForm(Request $request, ?string $module = null): View
    {
        $module ??= $request->route('module');
        $modules = WorkspaceRegistry::all();
        $selectedModule = $module ? ($modules[$module] ?? null) : null;
        abort_unless($module === null || is_array($selectedModule), 404);

        return view('auth.index', [
            'mode' => 'login',
            'modules' => $modules,
            'registrationModules' => WorkspaceRegistry::publicRegistrationWorkspaces(),
            'module' => $module,
            'selectedModule' => $selectedModule,
        ]);
    }

    public function registerForm(Request $request, ?string $module = null): View
    {
        $module ??= $request->route('module');
        abort_unless($module === null, 403, 'Ask your administrator for an invitation to this workspace.');

        $modules = WorkspaceRegistry::all();

        return view('auth.index', [
            'mode' => 'register',
            'modules' => $modules,
            'registrationModules' => WorkspaceRegistry::publicRegistrationWorkspaces(),
            'module' => $module,
            'selectedModule' => null,
        ]);
    }

    public function register(): never
    {
        abort(403, 'Ask your administrator for an invitation to this workspace.');
    }

    public function authenticate(Request $request, LoginAction $loginAction, AuthService $auth, OtpService $otp, ?string $module = null): RedirectResponse
    {
        $module ??= $request->route('module');
        $loginModules = WorkspaceRegistry::all();
        $allowedModules = $module ? [$module] : array_merge(['auto'], array_keys($loginModules));
        $credentials = $request->validate([
            'login' => ['required_without:email', 'string', 'max:255'],
            'email' => ['required_without:login', 'nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'school_slug' => ['nullable', 'string', 'max:150'],
            'module' => [$module ? 'nullable' : 'required', Rule::in($allowedModules)],
        ]);
        $selectedModuleKey = $module ?? $credentials['module'];
        $selectedModule = $loginModules[$selectedModuleKey] ?? null;
        $login = $credentials['login'] ?? $credentials['email'];
        try {
            $user = $loginAction->verifyCredentials($request, $login, $credentials['password'], $credentials['school_slug'] ?? null);
        } catch (HttpException $exception) {
            throw ValidationException::withMessages(['login' => $exception->getMessage()]);
        }

        if ($user->school_id && blank($credentials['school_slug'] ?? null)) {
            throw ValidationException::withMessages(['school_slug' => 'Enter your school workspace slug to continue.']);
        }

        $sharedSchoolLogin = $request->routeIs('school-admin.login.store')
            && in_array($user->role, ['school_owner', 'librarian', 'transport_manager'], true);
        if ($sharedSchoolLogin) {
            $selectedModuleKey = $user->role;
            $selectedModule = $loginModules[$selectedModuleKey] ?? null;
        }

        if ($selectedModuleKey !== 'auto' && (! is_array($selectedModule) || $user->role !== $selectedModule['role'])) {
            throw ValidationException::withMessages(['module' => 'This account does not have access to the selected workspace.']);
        }

        if (in_array($user->role, ['school_admin', 'school_owner', 'principal', 'teacher', 'student', 'parent', 'accountant', 'hr', 'librarian', 'transport_manager'], true) && blank($user->school_id)) {
            throw ValidationException::withMessages(['login' => 'This account is not assigned to a school workspace. Contact your administrator.']);
        }

        if ($user->role === 'vendor' && ! $user->vendor()->exists()) {
            throw ValidationException::withMessages(['login' => 'This account does not have a vendor workspace.']);
        }

        if ($user->mfa_enabled) {
            $otp->send($user);
            $request->session()->put('auth.pending_user_id', $user->id);
            $request->session()->put('auth.pending_module', $selectedModuleKey);
            $request->session()->put('auth.pending_remember', $request->boolean('remember'));

            return redirect()->to(route('auth.challenge', [], false));
        }

        $auth->establish($request, $user, $request->boolean('remember'));

        $intended = $request->query('intended', $request->session()->pull('url.intended'));
        $intendedPath = is_string($intended) ? parse_url($intended, PHP_URL_PATH) : null;
        $intendedHost = is_string($intended) ? parse_url($intended, PHP_URL_HOST) : null;
        if (
            is_string($intendedPath)
            && str_starts_with($intendedPath, '/')
            && ! str_starts_with($intendedPath, '//')
            && ! str_contains($intendedPath, '\\')
            && (! $intendedHost || $intendedHost === $request->getHost())
            && $this->userCanAccessPath($user->role, $intendedPath, $user->school_id !== null)
        ) {
            $query = parse_url($intended, PHP_URL_QUERY);

            return redirect($intendedPath.($query ? '?'.$query : ''));
        }

        return redirect($this->destinationForRole($user->role));
    }

    public function challenge(): View
    {
        abort_unless(session()->has('auth.pending_user_id'), 403, 'Your sign-in request has expired.');

        return view('auth.challenge');
    }

    public function verifyOtp(Request $request, OtpService $otp, AuthService $auth): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = $this->pendingUser($request);
        if (! $otp->verify($user, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'That verification code is invalid or has expired.']);
        }

        return $this->completeChallenge($request, $user, $auth);
    }

    public function verifyRecoveryCode(Request $request, MfaService $mfa, AuthService $auth): RedirectResponse
    {
        $data = $request->validate(['recovery_code' => ['required', 'string', 'max:64']]);
        $user = $this->pendingUser($request);
        if (! $mfa->verifyRecoveryCode($user, $data['recovery_code'])) {
            throw ValidationException::withMessages(['recovery_code' => 'That recovery code is invalid or has already been used.']);
        }

        return $this->completeChallenge($request, $user, $auth);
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

    private function pendingUser(Request $request): User
    {
        $userId = $request->session()->get('auth.pending_user_id');
        abort_unless($userId, 403, 'Your sign-in request has expired.');

        return User::withoutGlobalScope(TenantScope::class)->whereKey($userId)->where('is_active', true)->firstOrFail();
    }

    private function completeChallenge(Request $request, User $user, AuthService $auth): RedirectResponse
    {
        $pendingModule = $request->session()->get('auth.pending_module');
        if (is_string($pendingModule) && $pendingModule !== 'auto') {
            $pendingRole = WorkspaceRegistry::find($pendingModule)['role'] ?? null;
            abort_unless($pendingRole && $user->role === $pendingRole, 403, 'This account does not have access to the selected workspace.');
        }
        $request->session()->forget('auth.pending_module');
        $remember = (bool) $request->session()->pull('auth.pending_remember', false);
        $request->session()->forget('auth.pending_user_id');
        $auth->establish($request, $user, $remember);

        $intended = $request->session()->pull('url.intended');
        $intendedPath = is_string($intended) ? parse_url($intended, PHP_URL_PATH) : null;
        $intendedHost = is_string($intended) ? parse_url($intended, PHP_URL_HOST) : null;
        if (
            is_string($intendedPath)
            && str_starts_with($intendedPath, '/')
            && ! str_starts_with($intendedPath, '//')
            && ! str_contains($intendedPath, '\\')
            && (! $intendedHost || $intendedHost === $request->getHost())
            && $this->userCanAccessPath($user->role, $intendedPath, $user->school_id !== null)
        ) {
            $query = parse_url($intended, PHP_URL_QUERY);

            return redirect($intendedPath.($query ? '?'.$query : ''));
        }

        return redirect($this->destinationForRole($user->role));
    }

    public function logout(Request $request): RedirectResponse
    {
        $loginRoute = $this->loginRouteForRole($request->user()?->role);
        $apiTokenId = $request->session()->pull('api_token_id');
        if ($apiTokenId && $request->user()) {
            app(AuthenticationAuditService::class)->record('auth.logout', $request->user(), $request);
            DB::table('personal_access_tokens')
                ->where('id', $apiTokenId)
                ->where('user_id', $request->user()->getKey())
                ->delete();
        }
        Auth::guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(route($loginRoute, [], false))->with('status', 'You have been signed out.');
    }

    private function userCanAccessPath(string $role, string $path, bool $hasSchool): bool
    {
        if ($role === 'super_admin') {
            return true;
        }

        $allowedPrefixes = ['/dashboard'];
        $workspacePath = WorkspaceRegistry::forRole($role)['path'] ?? null;
        // Legacy per-role homes (/workspace for school_admin/owner/librarian/
        // transport fixes the /workspace prefix already covered above).
        if (filled($workspacePath)) {
            $allowedPrefixes[] = '/'.trim($workspacePath, '/');
        }
        if ($role !== 'student') {
            $allowedPrefixes[] = '/marketplace';
        }

        if (str_starts_with($path, '/marketplace') && ! $hasSchool) {
            return false;
        }

        foreach ($allowedPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    private function destinationForRole(string $role): string
    {
        // Single EduNexa dashboard for every ERP role. The marketplace vendor
        // account (not one of the 11 ERP workspaces) keeps its own home.
        if ($role === 'vendor') {
            return route('vendor.dashboard', [], false);
        }

        if (WorkspaceRegistry::edunexaKeyForRole($role) !== null) {
            return '/dashboard';
        }

        return route(WorkspaceRegistry::forRole($role)['home_route'] ?? 'platform.home', [], false);
    }

    private function loginRouteForRole(?string $role): string
    {
        // Single auth module: every ERP role signs out to the one /login page.
        // Legacy per-role login URLs remain as entry points (they preselect
        // the workspace), but the canonical sign-in page is shared.
        return $role === 'vendor' ? 'vendor.login' : 'login';
    }
}
