<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $modules = collect(config('portals.modules', []))->map(function (array $module, string $key): array {
            $loginRoute = $module['login_route'] ?? 'module.login';
            $registerRoute = $module['register_route'] ?? 'module.register';

            return [
                ...$module,
                'login_url' => route($loginRoute, isset($module['login_route']) ? [] : ['module' => $key]),
                'register_url' => route($registerRoute, isset($module['register_route']) ? [] : ['module' => $key]),
                'module_login_url' => route('module.login', ['module' => $key]),
            ];
        });

        return view('home', [
            'modules' => $modules,
            'currentYear' => now()->year,
        ]);
    }
}
