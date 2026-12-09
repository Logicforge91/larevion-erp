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
    public function loginForm(): View
    {
        return view('auth.login', [
            'modules' => config('portals.modules', []),
        ]);
    }

    public function registerForm(): View
    {
        return view('auth.register', [
            'modules' => collect(config('portals.modules', []))
                ->only(config('portals.invitation_roles', []))
                ->all(),
        ]);
    }

    public function register(Request $request, InvitationService $invitations): RedirectResponse
    {
        $hasInvitationToken = filled($request->input('invitation_token'));
        $data = $request->validate([
            'module' => ['required', Rule::in(config('portals.invitation_roles', []))],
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
            if ($selectedRole !== 'super_admin') {
                throw ValidationException::withMessages(['invitation_token' => 'An invitation token is required for this workspace.']);
            }

            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'super_admin',
                'is_active' => true,
            ]);
            $user->sendEmailVerificationNotification();

            return redirect()->route('login', ['module' => $data['module']])->with('status', 'Your account was created. Verify your email before signing in.');
        }

        $invitationRole = $invitations->roleForToken($data['invitation_token']);
        if (! $invitationRole) {
            throw ValidationException::withMessages(['invitation_token' => 'This invitation is invalid or expired.']);
        }

        if (! is_array($selectedModule) || $invitationRole !== $selectedRole) {
            throw ValidationException::withMessages(['module' => 'This invitation is for a different workspace.']);
        }

        $invitations->accept($data['invitation_token'], $data['name'], $data['password']);

        return redirect()->route('login', ['module' => $data['module']])->with('status', 'Your account was created. Verify your email before signing in.');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'module' => ['nullable', Rule::in(array_merge(['auto'], array_keys(config('portals.modules', []))))],
        ]);

        if (! Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }

        $module = $credentials['module'] ?? 'auto';
        $selectedModule = config('portals.modules.'.$module);
        if ($module !== 'auto' && (! is_array($selectedModule) || $request->user()->role !== $selectedModule['role'])) {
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
        Auth::guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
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
}
