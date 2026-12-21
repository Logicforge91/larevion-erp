<?php

namespace App\Http\Controllers;

use App\Models\AdmissionApplication;
use App\Models\AttendanceSession;
use App\Models\FeeInvoice;
use App\Models\MenuItem;
use App\Models\Scopes\TenantScope;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\SupportTicket;
use App\Services\AuthorizationService;
use App\Services\PermissionService;
use App\Services\SiteContentService;
use App\Services\SubscriptionService;
use App\Support\CurrencySymbol;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class HomeController extends Controller
{
    public function index(SiteContentService $content): View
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

        $homeContent = $content->section('home');
        $homeContent['title_lines'] = collect($homeContent['title_lines'] ?? [])
            ->map(fn ($line): string => str_replace('{brand}', (string) config('app.name', 'EduNexa'), (string) $line))
            ->all();
        $workspaceCount = count(WorkspaceRegistry::edunexaWorkspaces());
        $homeContent['stats'] = collect($homeContent['stats'] ?? [])
            ->map(fn ($stat): array => [
                str_replace('{workspaces}', (string) $workspaceCount, (string) ($stat[0] ?? '')),
                (string) ($stat[1] ?? ''),
            ])
            ->all();

        return view('home', [
            'content' => $homeContent,
            ...$this->homePreview(),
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

    public function pricing(SubscriptionService $subscriptions, SiteContentService $content): View
    {
        return view('pricing', [
            ...$content->page('pricing'),
            'plans' => $subscriptions->plans(),
        ]);
    }

    /**
     * Dedicated feature detail pages (/features/{slug}) — one landing page
     * per homepage feature card, rendered from the site-content settings
     * layer so platform administrators can update feature copy without a
     * deployment.
     */
    public function feature(string $slug, SiteContentService $content): View
    {
        $features = $content->features();
        abort_unless(array_key_exists($slug, $features), 404);

        $slugs = array_keys($features);
        $position = array_search($slug, $slugs, true);

        return view('website.feature', [
            'feature' => $features[$slug],
            'slug' => $slug,
            'allFeatures' => $features,
            'previousFeature' => $position > 0 ? ['slug' => $slugs[$position - 1], 'label' => $features[$slugs[$position - 1]]['label']] : null,
            'nextFeature' => $position < count($slugs) - 1 ? ['slug' => $slugs[$position + 1], 'label' => $features[$slugs[$position + 1]]['label']] : null,
        ]);
    }

    /**
     * Static marketing pages (features, privacy, …) rendered from dynamic
     * site content instead of literals embedded in the route definitions.
     *
     * The schools page doubles as the canonical platform directory:
     * /schools?workspace=platform (or a bare /schools visit by a platform
     * user, e.g. the platform global-search form) renders the directory,
     * while everyone else gets the public marketing page.
     */
    public function page(Request $request, string $key, SiteContentService $content): View|RedirectResponse
    {
        if ($key === 'schools') {
            $workspace = $request->query('workspace');
            $user = $request->user();
            $platformAccess = $user && app(PermissionService::class)->hasPlatformAccess($user);

            if ($workspace === 'platform' || (($workspace === null || $workspace === '') && $platformAccess)) {
                if (! $platformAccess) {
                    if ($user) {
                        abort(403);
                    }

                    return redirect()->route('login', ['module' => 'platform']);
                }

                abort_unless(app(AuthorizationService::class)->allowsPlatform($user, 'platform.schools.view'), 403, 'Permission denied.');

                return app(SchoolManagementController::class)->index($request);
            }
        }

        abort_unless(array_key_exists($key, (array) config('site-content.pages', [])), 404);

        return view('website-page', $content->page($key));
    }

    public function contact(SiteContentService $content): View
    {
        return view('website-enquiry', [...$content->page('contact'), 'demo' => false]);
    }

    public function demo(SiteContentService $content): View
    {
        return view('website-enquiry', [
            ...$content->page('demo'),
            'demo' => true,
            'selectedPlan' => is_string(request('plan')) ? mb_substr(trim(request('plan')), 0, 120) : null,
        ]);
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
            'plan' => ['nullable', 'string', 'max:120'],
        ]);

        SupportTicket::create([
            'category' => $demo ? 'demo_request' : 'sales_enquiry',
            'subject' => ($demo ? 'Demo request from ' : 'Enquiry from ').$data['school_name'],
            'description' => $data['requirements']."\n\nReply to: ".$data['email']
                .(isset($data['campuses']) ? "\nCampuses: ".$data['campuses'] : '')
                .(isset($data['plan']) && $data['plan'] !== '' ? "\nPlan of interest: ".$data['plan'] : '')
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
        } catch (Throwable) {
            $databaseOperational = false;
        }

        try {
            $workspacesOperational = $databaseOperational
            && Schema::hasTable('workspace_menu_items')
            && Schema::hasTable('permissions')
            && MenuItem::query()->exists();
        } catch (Throwable) {
            $workspacesOperational = false;
        }

        return view('website.status', [
            'databaseOperational' => $databaseOperational,
            'workspacesOperational' => $workspacesOperational,
            'checkedAt' => now(),
        ]);
    }

    public function sitemap(SiteContentService $content): Response
    {
        $paths = [
            '/',
            '/features',
            '/solutions',
            '/pricing',
            '/schools',
            '/about',
            '/help',
            '/contact',
            '/demo',
            '/privacy',
            '/terms',
            '/accessibility',
            '/status',
        ];

        foreach ($content->featureSlugs() as $slug) {
            $paths[] = '/features/'.$slug;
        }

        return response()
            ->view('website.sitemap', [
                'urls' => array_map(fn (string $path): string => url($path), $paths),
                'lastModified' => now()->toDateString(),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * Live platform-wide figures for the homepage preview. Aggregate
     * counts/sums only (no tenant-identifying detail); every query is
     * guarded so the public page still renders when a table is missing
     * or the database is offline.
     *
     * @return array{previewStats: list<array{label: string, value: string}>, previewBars: list<array{label: string, width: int}>, previewTasks: list<string>}
     */
    private function homePreview(): array
    {
        $students = null;
        $attendanceRate = null;
        $feesCollected = null;
        $feesCurrency = null;
        $feesHaveMixedCurrencies = false;
        $bars = [];
        $tasks = [];

        try {
            if (Schema::hasTable('students')) {
                $students = Student::withoutGlobalScope(TenantScope::class)->count();
            }

            if (Schema::hasTable('student_attendance') && Schema::hasTable('attendance_sessions')) {
                $since = now()->subDays(30)->toDateString();
                $rows = StudentAttendance::withoutGlobalScope(TenantScope::class)
                    ->with(['session' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)->select(['id', 'session_date'])])
                    ->whereHas('session', fn ($query) => $query->withoutGlobalScope(TenantScope::class)->where('session_date', '>=', $since))
                    ->get()
                    ->groupBy(fn (StudentAttendance $attendance): string => $attendance->session?->session_date?->toDateString() ?: '')
                    ->filter(fn ($records, string $date): bool => $date !== '')
                    ->map(fn ($records, string $date): object => (object) [
                        'session_date' => $date,
                        'total' => $records->count(),
                        'present' => $records->filter(fn (StudentAttendance $attendance): bool => in_array(strtolower((string) $attendance->status), ['present', 'late'], true))->count(),
                    ])
                    ->sortByDesc('session_date')
                    ->take(4)
                    ->sortBy('session_date')
                    ->values();

                $total = (int) $rows->sum('total');
                $present = (int) $rows->sum('present');
                if ($total > 0) {
                    $attendanceRate = (int) round($present / $total * 100);
                }

                $bars = $rows->map(fn ($row): array => [
                    'label' => Carbon::parse($row->session_date)->format('D'),
                    'width' => (int) $row->total > 0 ? (int) round((int) $row->present / (int) $row->total * 100) : 0,
                ])->all();
            }

            if (Schema::hasTable('fee_invoices') && Schema::hasColumn('fee_invoices', 'currency')) {
                $currencies = FeeInvoice::withoutGlobalScope(TenantScope::class)
                    ->whereNotNull('currency')
                    ->where('currency', '<>', '')
                    ->distinct()
                    ->pluck('currency')
                    ->map(fn (mixed $currency): string => strtoupper(trim((string) $currency)))
                    ->filter()
                    ->values();

                if ($currencies->count() === 1) {
                    $feesCurrency = $currencies->first();
                    $feesCollected = (float) FeeInvoice::withoutGlobalScope(TenantScope::class)->sum('amount_paid');
                } else {
                    $feesHaveMixedCurrencies = $currencies->count() > 1;
                }
            }

            if (Schema::hasTable('admission_applications')) {
                $pendingAdmissions = AdmissionApplication::withoutGlobalScope(TenantScope::class)
                    ->whereIn('status', ['submitted', 'under_review', 'pending'])
                    ->count();
                if ($pendingAdmissions > 0) {
                    $tasks[] = $pendingAdmissions.' admissions to review';
                }
            }

            if (Schema::hasTable('attendance_sessions')) {
                $sessionsToday = AttendanceSession::withoutGlobalScope(TenantScope::class)->whereDate('session_date', now()->toDateString())->count();
                $tasks[] = $sessionsToday > 0 ? $sessionsToday.' attendance registers today' : 'Attendance register';
            }

            if (Schema::hasTable('fee_invoices')) {
                $openInvoices = FeeInvoice::withoutGlobalScope(TenantScope::class)
                    ->whereNotIn('status', ['paid', 'cancelled', 'canceled'])
                    ->count();
                if ($openInvoices > 0) {
                    $tasks[] = number_format($openInvoices).' open fee invoices';
                }
            }
        } catch (Throwable) {
            // Public preview stays renderable with placeholder dashes.
        }

        return [
            'previewStats' => [
                ['label' => 'Students', 'value' => $students !== null ? number_format($students) : '—'],
                ['label' => 'Attendance', 'value' => $attendanceRate !== null ? $attendanceRate.'%' : '—'],
                ['label' => 'Fees collected', 'value' => $feesHaveMixedCurrencies ? 'Multiple currencies' : ($feesCollected !== null && $feesCurrency !== null ? $this->formatCompactMoney($feesCollected, $feesCurrency) : '—')],
            ],
            'previewBars' => $bars,
            'previewTasks' => $tasks !== [] ? $tasks : ['Live school activity will appear here'],
        ];
    }

    private function formatCompactMoney(float $amount, string $currency): string
    {
        $symbol = CurrencySymbol::forCode($currency);

        if ($amount >= 1000000000) {
            return $symbol.number_format($amount / 1000000000, 1).'B';
        }

        if ($amount >= 1000000) {
            return $symbol.number_format($amount / 1000000, 1).'M';
        }

        if ($amount >= 1000) {
            return $symbol.number_format($amount / 1000, 1).'K';
        }

        return $symbol.number_format($amount, 0);
    }
}
