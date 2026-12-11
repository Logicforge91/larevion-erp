<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class VendorAuthController extends Controller
{
    public function registerForm(): View
    {
        $modules = config('portals.modules', []);

        return view('auth.index', [
            'mode' => 'register',
            'modules' => $modules,
            'registrationModules' => collect($modules)
                ->only(array_merge(config('portals.invitation_roles', []), ['vendor']))
                ->all(),
            'module' => 'vendor',
            'selectedModule' => $modules['vendor'] ?? null,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:180'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'terms' => ['accepted'],
        ]);

        $user = DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'vendor',
            ]);

            $baseSlug = Str::slug($data['business_name']);
            $slug = $baseSlug;
            $suffix = 1;
            while ($user->vendor()->where('slug', $slug)->exists() || Vendor::query()->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            $user->vendor()->create([
                'business_name' => $data['business_name'],
                'slug' => $slug,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'status' => 'pending',
            ]);

            return $user;
        });

        $user->forceFill(['last_login_at' => now()])->save();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('vendor.dashboard')->with('status', 'Your vendor workspace is ready.');
    }
}
