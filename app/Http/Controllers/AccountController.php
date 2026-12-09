<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function loginForm(?string $module = null): View
    {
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

    public function registerForm(?string $module = null): View
    {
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

    public function register(Request $request, InvitationService $invitations, ?string $module = null): RedirectResponse
    {
        $hasInvitationToken = filled($request->input('invitation_token'));
        $registrationModules = collect(config('portals.modules', []))
            ->only(config('portals.invitation_roles', []))
            ->all();
        $allowedModules = $module ? [$module] : array_keys($registrationModules);
        $data = $request->validate([
            'module' => ['required', Rule::in($allowedModules)],
            'invitation_token' => ['nullable', 'string', 'max:255'],
            'email' => [
                Rule::requiredIf(! $hasInvitationToken),
                'nullable',
                'email',
                'max:255',
                Rule::when(! $hasInvitationToken, [Rule::unique('users', 'email')]),
            ],
            'name' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $selectedModule = config('portals.modules.'.$data['module']);
        $selectedRole = is_array($selectedModule) ? ($selectedModule['role'] ?? null) : null;

        if (! $hasInvitationToken) {
            if (! in_array($selectedRole, ['student', 'parent'], true)) {
                throw ValidationException::withMessages(['invitation_token' => 'An invitation token is required for this workspace.']);
            }

            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $selectedRole,
                'is_active' => true,
            ]);
            $user->sendEmailVerificationNotification();

            return redirect()->route('module.login', ['module' => $data['module']])->with('status', 'Your account was created. Verify your email before signing in.');
        }

        $invitationRole = $invitations->roleForToken($data['invitation_token']);
        if (! $invitationRole) {
            throw ValidationException::withMessages(['invitation_token' => 'This invitation is invalid or expired.']);
        }

        if (! is_array($selectedModule) || $invitationRole !== $selectedRole) {
            throw ValidationException::withMessages(['module' => 'This invitation is for a different workspace.']);
        }

        $invitations->accept($data['invitation_token'], $data['name'], $data['password']);

        return redirect()->route('module.login', ['module' => $data['module']])->with('status', 'Your account was created. Verify your email before signing in.');
    }

    public function authenticate(Request $request, ?string $module = null): RedirectResponse
    {
        $loginModules = config('portals.modules', []);
        $allowedModules = $module ? [$module] : array_merge(['auto'], array_keys($loginModules));
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'module' => [$module ? 'nullable' : 'required', Rule::in($allowedModules)],
        ]);

        if (! Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }

        $selectedModuleKey = $module ?? $credentials['module'];
        $selectedModule = config('portals.modules.'.$selectedModuleKey);
        if ($selectedModuleKey !== 'auto' && (! is_array($selectedModule) || $request->user()->role !== $selectedModule['role'])) {
            Auth::logout();

            return back()->withErrors(['module' => 'This account does not have access to the selected workspace.'])->withInput();
        }

        if ($request->user()->role === 'vendor' && ! $request->user()->vendor()->exists()) {
            Auth::logout();

            return back()->withErrors(['email' => 'This account does not have a vendor workspace.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();

        $destination = $this->destinationForRole($request->user()->role);

        $intended = $request->query('intended', $request->session()->pull('url.intended'));
        $intendedPath = is_string($intended) ? parse_url($intended, PHP_URL_PATH) : null;
        $intendedHost = is_string($intended) ? parse_url($intended, PHP_URL_HOST) : null;
        if (
            is_string($intendedPath)
            && str_starts_with($intendedPath, '/')
            && ! str_starts_with($intendedPath, '//')
            && ! str_contains($intendedPath, '\\')
            && (! $intendedHost || $intendedHost === $request->getHost())
            && $this->userCanAccessPath($request->user()->role, $intendedPath, $request->user()->school_id !== null)
        ) {
            $query = parse_url($intended, PHP_URL_QUERY);

            return redirect($intendedPath.($query ? '?'.$query : ''));
        }

        return redirect($destination);
    }

    public function logout(Request $request): RedirectResponse
    {
        $loginRoute = $request->user()?->role === 'super_admin' ? 'super-admin.login' : 'login';
        Auth::guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($loginRoute)->with('status', 'You have been signed out.');
    }

    private function userCanAccessPath(string $role, string $path, bool $hasSchool): bool
    {
        if ($role === 'super_admin') {
            return true;
        }

        $allowedPrefixes = match ($role) {
            'vendor' => ['/vendor'],
            'school_admin' => ['/school-admin', '/marketplace'],
            'principal' => ['/principal-portal', '/marketplace'],
            'teacher' => ['/teacher-portal', '/marketplace'],
            'student' => ['/student-portal', '/marketplace'],
            'parent' => ['/parent-portal', '/marketplace'],
            'accountant' => ['/accountant-portal', '/marketplace'],
            'hr' => ['/hr-portal', '/marketplace'],
            default => [],
        };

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
                return route($module['route']);
            }
        }

        return route('dashboard');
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
