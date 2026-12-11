<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\AuthenticationAuditService;
use App\Services\AuthService;
use App\Services\LoginAction;
use App\Services\MfaService;
use App\Services\OtpService;
use App\Services\PasswordResetService;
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
        $modules = config('portals.modules', []);
        $selectedModule = $module ? ($modules[$module] ?? null) : null;
        abort_unless($module === null || is_array($selectedModule), 404);

        return view('auth.index', [
            'mode' => 'login',
            'modules' => $modules,
            'registrationModules' => $this->registrationModules($modules),
            'module' => $module,
            'selectedModule' => $selectedModule,
        ]);
    }

    public function registerForm(Request $request, ?string $module = null): View
    {
        $module ??= $request->route('module');
        $modules = config('portals.modules', []);
        $selectedModule = $module ? ($modules[$module] ?? null) : null;
        abort_unless($module === null || is_array($selectedModule), 404);

        return view('auth.index', [
            'mode' => 'register',
            'modules' => $modules,
            'registrationModules' => $this->registrationModules($modules),
            'module' => $module,
            'selectedModule' => $selectedModule,
        ]);
    }

    public function register(Request $request, ?string $module = null): RedirectResponse
    {
        $module ??= $request->route('module');
        $registrationModules = collect(config('portals.modules', []))
            ->only(config('portals.invitation_roles', []))
            ->all();
        $allowedModules = $module ? [$module] : array_keys($registrationModules);
        $selectedModuleKey = $module ?? $request->input('module');
        $moduleDefinition = is_string($selectedModuleKey) ? config('portals.modules.'.$selectedModuleKey) : null;
        $selectedRole = is_array($moduleDefinition) ? ($moduleDefinition['role'] ?? null) : null;
        $schoolScopedRoles = ['school_admin', 'school_owner', 'principal', 'teacher', 'student', 'parent', 'accountant', 'hr', 'librarian', 'transport_manager'];
        $data = $request->validate([
            'module' => ['required', Rule::in($allowedModules)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'name' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'school_slug' => [
                Rule::requiredIf(in_array($selectedRole, $schoolScopedRoles, true)),
                'nullable',
                'string',
                'max:150',
                Rule::exists('schools', 'slug')->where(fn ($query) => $query->where('status', 'active')),
            ],
        ]);

        $selectedModule = config('portals.modules.'.$data['module']);
        $selectedRole = is_array($selectedModule) ? ($selectedModule['role'] ?? null) : null;
        $school = filled($data['school_slug'] ?? null)
            ? School::withoutGlobalScope(TenantScope::class)->where('slug', $data['school_slug'])->where('status', 'active')->firstOrFail()
            : null;

        $user = DB::transaction(function () use ($data, $selectedRole, $school): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'school_id' => $school?->getKey(),
                'role' => $selectedRole,
                'is_active' => true,
            ]);

            if ($school) {
                TenantMembership::withoutGlobalScope(TenantScope::class)->create([
                    'tenant_id' => $school->tenant_id,
                    'user_id' => $user->getKey(),
                    'role' => $selectedRole,
                    'status' => 'active',
                ]);
            }

            return $user;
        });
        $user->sendEmailVerificationNotification();

        return redirect()->route($selectedModule['login_route'])->with('status', 'Your account was created. Verify your email before signing in.');
    }

    public function authenticate(Request $request, LoginAction $loginAction, AuthService $auth, OtpService $otp, ?string $module = null): RedirectResponse
    {
        $module ??= $request->route('module');
        $loginModules = config('portals.modules', []);
        $allowedModules = $module ? [$module] : array_merge(['auto'], array_keys($loginModules));
        $credentials = $request->validate([
            'login' => ['required_without:email', 'string', 'max:255'],
            'email' => ['required_without:login', 'nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'school_slug' => ['nullable', 'string', 'max:150'],
            'module' => [$module ? 'nullable' : 'required', Rule::in($allowedModules)],
        ]);
        $selectedModuleKey = $module ?? $credentials['module'];
        $selectedModule = config('portals.modules.'.$selectedModuleKey);
        $login = $credentials['login'] ?? $credentials['email'];
        try {
            $user = $loginAction->verifyCredentials($request, $login, $credentials['password'], $credentials['school_slug'] ?? null);
        } catch (HttpException $exception) {
            throw ValidationException::withMessages(['login' => $exception->getMessage()]);
        }

        if ($user->school_id && blank($credentials['school_slug'] ?? null)) {
            throw ValidationException::withMessages(['school_slug' => 'Enter your school workspace slug to continue.']);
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
            $pendingRole = data_get(config('portals.modules.'.$pendingModule), 'role');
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

        $allowedPrefixes = [];
        foreach (config('portals.modules', []) as $module) {
            if (($module['role'] ?? null) === $role && filled($module['path'] ?? null)) {
                $allowedPrefixes[] = '/'.trim($module['path'], '/');
            }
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
        foreach (config('portals.modules', []) as $module) {
            if (($module['role'] ?? null) === $role) {
                return route($module['route'], [], false);
            }
        }

        return route('platform.home', [], false);
    }

    private function loginRouteForRole(?string $role): string
    {
        foreach (config('portals.modules', []) as $module) {
            if (($module['role'] ?? null) === $role && filled($module['login_route'] ?? null)) {
                return (string) $module['login_route'];
            }
        }

        return 'login';
    }

    /**
     * @param  array<string, array<string, mixed>>  $modules
     * @return array<string, array<string, mixed>>
     */
    private function registrationModules(array $modules): array
    {
        return collect($modules)
            ->only(array_merge(config('portals.invitation_roles', []), ['vendor']))
            ->all();
    }
}
