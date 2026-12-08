<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();

        $destination = match ($request->user()->role) {
            'vendor' => route('vendor.dashboard'),
            'school_admin' => route('school-admin.dashboard'),
            'principal' => route('principal.portal'),
            'teacher' => route('teacher.portal'),
            'student' => route('student.portal'),
            'parent' => route('parent.portal'),
            'accountant' => route('accountant.portal'),
            'hr' => route('hr.portal'),
            default => route('dashboard'),
        };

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
}
