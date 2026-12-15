<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Services\SubscriptionService;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $modules = collect(WorkspaceRegistry::all());
        $tones = [
            'platform' => 'teal',
            'school_owner' => 'blue',
            'school_admin' => 'orange',
            'principal' => 'blue',
            'teacher' => 'teal',
            'hr' => 'orange',
            'accountant' => 'blue',
            'librarian' => 'teal',
            'transport_manager' => 'blue',
            'student' => 'teal',
            'parent' => 'blue',
            'vendor' => 'teal',
        ];
        $portal = static function (string $key, ?string $registerModule = null) use ($modules, $tones): array {
            $module = $modules->get($key, []);

            return [
                ...$module,
                'tone' => $module['tone'] ?? ($tones[$key] ?? 'blue'),
                'description' => $module['description'] ?? ($module['tagline'] ?? $key),
                'login_url' => route('login', ['module' => $key], false),
                'register_url' => $registerModule ? route('register', ['module' => $registerModule], false) : null,
            ];
        };

        return view('home', [
            'learnerPortals' => [
                $portal('student'),
                $portal('parent'),
            ],
            'managementPortals' => [
                $portal('platform'),
                $portal('school_owner'),
                $portal('school_admin'),
                $portal('principal'),
                $portal('teacher'),
                $portal('hr'),
                $portal('accountant'),
                $portal('librarian'),
                $portal('transport_manager'),
            ],
            'vendorPortal' => $portal('vendor', 'vendor'),
            'currentYear' => now()->year,
        ]);
    }

    public function pricing(SubscriptionService $subscriptions): View
    {
        return view('pricing', ['plans' => $subscriptions->plans()]);
    }

    public function submitEnquiry(Request $request): RedirectResponse
    {
        $demo = $request->routeIs('website.demo.store');
        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254'],
            'campuses' => ['nullable', 'integer', 'between:1,10000'],
            'requirements' => ['required', 'string', 'max:4000'],
            'preferred_schedule' => ['nullable', 'string', 'max:160'],
        ]);

        SupportTicket::create([
            'category' => $demo ? 'demo_request' : 'sales_enquiry',
            'subject' => ($demo ? 'Demo request from ' : 'Enquiry from ').$data['school_name'],
            'description' => $data['requirements']."\n\nReply to: ".$data['email']
                .(isset($data['campuses']) ? "\nCampuses: ".$data['campuses'] : '')
                .(isset($data['preferred_schedule']) ? "\nPreferred schedule: ".$data['preferred_schedule'] : ''),
        ]);

        return redirect()->route($demo ? 'website.demo' : 'website.contact')
            ->with('status', $demo ? 'Your demo request has been received.' : 'Your enquiry has been received.');
    }

    public function status(): View
    {
        try {
            DB::connection()->getPdo();
            $databaseOperational = true;
        } catch (\Throwable) {
            $databaseOperational = false;
        }

        try {
            $workspacesOperational = $databaseOperational
                && Schema::hasTable('workspace_menu_items')
                && Schema::hasTable('permissions')
                && DB::table('workspace_menu_items')->exists();
        } catch (\Throwable) {
            $workspacesOperational = false;
        }

        return view('website.status', [
            'databaseOperational' => $databaseOperational,
            'workspacesOperational' => $workspacesOperational,
            'checkedAt' => now(),
        ]);
    }

    public function platformOwner(): View
    {
        return view('platform-owner', ['currentYear' => now()->year]);
    }
}
