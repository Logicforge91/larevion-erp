<?php

namespace App\Http\Controllers;

use App\Auth\RegistrationService;
use App\Auth\SessionTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * Compatibility wrapper for the legacy vendor registration endpoints.
 * New registrations go through the canonical `/register?module=vendor`
 * (AccountController) which lands here in RegistrationService; signing in
 * is the unified `/login` like every other role.
 */
class VendorAuthController extends Controller
{
    public function registerForm(): RedirectResponse
    {
        return redirect()->to(route('register', ['module' => 'vendor'], false));
    }

    public function register(Request $request, RegistrationService $registration, SessionTokenService $sessions): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:180'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'terms' => ['accepted'],
        ]);

        $user = $registration->registerVendor($data);
        $sessions->establishWebSession($request, $user);

        return redirect()->route('vendor.dashboard')->with('status', 'Your vendor workspace is ready.');
    }
}
