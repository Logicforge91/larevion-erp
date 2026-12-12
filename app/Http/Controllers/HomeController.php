<?php

namespace App\Http\Controllers;

use App\Support\WorkspaceRegistry;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $modules = collect(WorkspaceRegistry::all());
        $portal = static function (string $key, string $loginRoute, ?string $registerRoute = null) use ($modules): array {
            $module = $modules->get($key, []);

            return [
                ...$module,
                'login_url' => route($loginRoute, [], false),
                'register_url' => $registerRoute ? route($registerRoute, [], false) : null,
            ];
        };

        return view('home', [
            'learnerPortals' => [
                $portal('student', 'student.login'),
                $portal('parent', 'parent.login'),
            ],
            'managementPortals' => [
                $portal('school_admin', 'school-admin.login'),
                $portal('principal', 'principal.login'),
                $portal('teacher', 'teacher.login'),
                $portal('hr', 'hr.login'),
                $portal('accountant', 'accountant.login'),
            ],
            'vendorPortal' => $portal('vendor', 'vendor.login', 'vendor.register'),
            'currentYear' => now()->year,
        ]);
    }

    public function platformOwner(): View
    {
        return view('platform-owner', ['currentYear' => now()->year]);
    }
}
