<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\SchoolApproval;
use App\Models\Student;
use App\Models\SubscriptionPayment;
use App\Models\Vendor;
use App\Support\Money;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(private readonly SchoolWorkspace $workspace) {}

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

        try {
            $schoolCount = School::query()->count();
            $activeSchools = School::query()->whereIn('status', ['active', 'approved'])->count();
            $studentCount = Student::query()->whereNotNull('school_id')->count();
            $recentSchools = School::query()->withCount('students')->latest('id')->limit(5)->get();
            $pendingApprovals = SchoolApproval::query()->whereIn('status', ['pending', 'submitted', 'under_review'])->count();
            $activeVendors = Vendor::query()->where('status', 'active')->count();

            $monthStart = now()->startOfMonth()->subMonths(5);
            $paymentsByMonth = SubscriptionPayment::query()
                ->where('status', 'paid')
                ->where('created_at', '>=', $monthStart)
                ->get(['amount', 'created_at'])
                ->groupBy(fn (SubscriptionPayment $payment): string => $payment->created_at->format('Y-m'))
                ->map(fn ($payments): int => (int) $payments->sum('amount'));
            $months = collect(range(5, 0))->map(fn (int $offset) => now()->startOfMonth()->subMonths($offset));
            $maxRevenueMinor = max(1, (int) $months->map(fn ($month): int => $paymentsByMonth->get($month->format('Y-m'), 0))->max());
            $revenueTrend = $months->map(function ($month) use ($paymentsByMonth, $maxRevenueMinor): array {
                $amountMinor = (int) $paymentsByMonth->get($month->format('Y-m'), 0);

                return [
                    'label' => $month->format('M'),
                    'amount' => Money::fromMinor($amountMinor),
                    'amountMinor' => $amountMinor,
                    'height' => $amountMinor > 0 ? max(8, (int) round(($amountMinor / $maxRevenueMinor) * 100)) : 0,
                ];
            })->all();
            $monthlyRevenue = Money::fromMinor((int) $paymentsByMonth->get(now()->format('Y-m'), 0));
        } catch (Throwable) {
            // Keep the dashboard available while the database is unavailable.
        }

        $statusTotal = max(1, $schoolCount);
        $activeDegrees = (int) round(($activeSchools / $statusTotal) * 360);

        return view('welcome', [
            'school' => $school,
            'schoolCount' => $schoolCount,
            'activeSchools' => $activeSchools,
            'studentCount' => $studentCount,
            'activeVendors' => $activeVendors,
            'monthlyRevenue' => $monthlyRevenue,
            'pendingApprovals' => $pendingApprovals,
            'revenueTrend' => $revenueTrend,
            'activeDegrees' => $activeDegrees,
            'recentSchools' => $recentSchools,
            'portals' => $this->portals(),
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
