<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\SchoolApproval;
use App\Models\Scopes\TenantScope;
use App\Models\Student;
use App\Models\Vendor;
use App\Services\RoleDashboardService;
use App\Support\Money;
use App\Support\SchoolWorkspace;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
        private readonly RoleDashboardService $roleDashboards,
    ) {}

    public function index(): View
    {
        $school = $this->workspace->current();
        $recentSchools = collect();
        $schoolCount = 0;
        $activeSchools = 0;
        $studentCount = 0;
        $pendingApprovals = 0;
        $activeVendors = 0;
        $monthlyRevenue = Money::fromMinor(0);
        $revenueTrend = [];
        $hasRevenueData = false;

        try {
            $stats = Cache::remember('platform-dashboard-stats:'.now()->format('Y-m'), 60, function (): array {
                $schoolQuery = School::withoutGlobalScope(TenantScope::class);
                $months = collect(range(5, 0))->map(fn (int $offset) => now()->startOfMonth()->subMonths($offset));
                $revenueExpressions = [];
                $revenueBindings = [];
                foreach ($months as $index => $month) {
                    $revenueExpressions[] = "COALESCE(SUM(CASE WHEN created_at >= ? AND created_at < ? THEN amount ELSE 0 END), 0) AS month_{$index}";
                    $revenueBindings[] = $month->toDateTimeString();
                    $revenueBindings[] = $month->copy()->addMonth()->toDateTimeString();
                }
                $revenue = DB::table('subscription_payments')
                    ->where('status', 'succeeded')
                    ->where('created_at', '>=', $months->first())
                    ->where('created_at', '<', $months->last()->copy()->addMonth())
                    ->selectRaw(implode(', ', $revenueExpressions), $revenueBindings)
                    ->first();

                return [
                    'schoolCount' => (clone $schoolQuery)->count(),
                    'activeSchools' => (clone $schoolQuery)->whereIn('status', ['active', 'approved'])->count(),
                    'studentCount' => Student::withoutGlobalScope(TenantScope::class)->whereNotNull('school_id')->count(),
                    'pendingApprovals' => SchoolApproval::withoutGlobalScope(TenantScope::class)->whereIn('status', ['pending', 'submitted', 'under_review'])->count(),
                    'activeVendors' => Vendor::query()->where('status', 'active')->count(),
                    'monthlyAmounts' => $months->keys()->map(fn (int $index): int => (int) ($revenue->{'month_'.$index} ?? 0))->all(),
                ];
            });

            $schoolCount = (int) $stats['schoolCount'];
            $activeSchools = (int) $stats['activeSchools'];
            $studentCount = (int) $stats['studentCount'];
            $pendingApprovals = (int) $stats['pendingApprovals'];
            $activeVendors = (int) $stats['activeVendors'];

            $schoolQuery = School::withoutGlobalScope(TenantScope::class);
            $recentSchools = (clone $schoolQuery)
                ->withCount(['students' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])
                ->latest('id')
                ->limit(5)
                ->get();

            $months = collect(range(5, 0))->map(fn (int $offset) => now()->startOfMonth()->subMonths($offset));
            $monthlyAmounts = collect($stats['monthlyAmounts']);
            $maxRevenueMinor = max(1, (int) $monthlyAmounts->max());
            $revenueTrend = $months->values()->map(function ($month, int $index) use ($monthlyAmounts, $maxRevenueMinor): array {
                $amountMinor = $monthlyAmounts->get($index, 0);

                return [
                    'label' => $month->format('M'),
                    'amount' => Money::fromMinor($amountMinor),
                    'amountMinor' => $amountMinor,
                    'height' => $amountMinor > 0 ? max(8, (int) round(($amountMinor / $maxRevenueMinor) * 100)) : 0,
                ];
            })->all();
            $hasRevenueData = (int) $monthlyAmounts->sum() > 0;
            $monthlyRevenue = Money::fromMinor((int) $monthlyAmounts->last());
        } catch (Throwable) {
            // Keep the dashboard available while the database is unavailable.
        }

        $statusTotal = max(1, $schoolCount);
        $activeDegrees = (int) round(($activeSchools / $statusTotal) * 360);

        $platformDashboard = $this->roleDashboards->platformDashboard();

        return view('welcome', [
            'school' => $school,
            'schoolCurrency' => match (strtoupper((string) ($school->currency ?? 'INR'))) {
                'USD' => '$',
                'EUR' => '€',
                'GBP' => '£',
                default => '₹',
            },
            'schoolCount' => $schoolCount,
            'activeSchools' => $activeSchools,
            'studentCount' => $studentCount,
            'activeVendors' => $activeVendors,
            'monthlyRevenue' => $monthlyRevenue,
            'pendingApprovals' => $pendingApprovals,
            'revenueTrend' => $revenueTrend,
            'hasRevenueData' => $hasRevenueData,
            'activeDegrees' => $activeDegrees,
            'recentSchools' => $recentSchools,
            'portals' => $this->portals(),
            'platformDashboard' => $platformDashboard,
            'ticketDetails' => collect($platformDashboard['recentTickets'])
                ->mapWithKeys(fn (array $ticket): array => [$ticket['detailId'] => ['title' => $ticket['subject'], 'eyebrow' => 'Support ticket', 'rows' => $ticket['rows']]])
                ->all(),
        ]);
    }

    private function portals(): array
    {
        $rolePortals = collect(config('portals.modules', []))->map(function (array $module, string $key): array {
            return [
                'key' => $key,
                'icon' => $module['icon'],
                'tone' => $module['tone'],
                'name' => $key === 'platform' ? 'Super Admin Portal' : $module['label'].' Portal',
                'description' => $module['description'],
                'platforms' => $module['platforms'] ?? ['Web'],
                'href' => route($module['home_route'] ?? $module['route']),
            ];
        })->values()->all();

        return [
            ...$rolePortals,
            ['icon' => 'marketplace', 'tone' => 'blue', 'name' => 'Marketplace', 'description' => 'Discover approved school resources and partners.', 'platforms' => ['Web', 'Mobile']],
            ['icon' => 'school', 'tone' => 'purple', 'name' => 'School Public Website', 'description' => 'Publish school information, locations and admissions details.', 'platforms' => ['Responsive Web']],
        ];
    }
}
