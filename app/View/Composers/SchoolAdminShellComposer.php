<?php

namespace App\View\Composers;

use Illuminate\View\View;

class SchoolAdminShellComposer
{
    public function compose(View $view): void
    {
        $data = $view->getData();
        $user = auth()->user();
        $school = $data['school'] ?? null;

        $name = $user?->name ?: 'Signed out';
        $role = $user?->role ? ucfirst(str_replace('_', ' ', $user->role)) : 'School admin';
        $initials = fn (string $value): string => collect(explode(' ', $value))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') ?: '—';
        $logo = $school?->logo_path
            ? (str_starts_with($school->logo_path, 'http') ? $school->logo_path : asset('storage/'.$school->logo_path))
            : null;

        $view->with([
            'headerUser' => $user,
            'headerName' => $name,
            'headerRole' => $role,
            'headerInitials' => $initials($name),
            'schoolInitials' => $initials((string) ($school?->name ?? '')),
            'schoolLogo' => $logo,
            'sidebarName' => $name,
            'sidebarRole' => $user?->role ? ucfirst(str_replace('_', ' ', $user->role)) : 'School administrator',
            'sidebarInitials' => $initials($name),
            'sidebarSchoolInitials' => $initials((string) ($school?->name ?? '')),
            'sidebarLogo' => $logo,
            'headerAttentionItems' => $data['attentionItems'] ?? [],
            'contextUrl' => fn (array $context): string => request()->fullUrlWithQuery($context),
            'headerSchools' => collect($data['headerSchools'] ?? [])
                ->map(fn (array $entry): array => [...$entry, 'initials' => $initials($entry['name'] ?? '')])
                ->all(),
        ]);

        $this->withHeaderContext($view, $data);
        $this->withSidebarState($view, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function withHeaderContext(View $view, array $data): void
    {
        $years = collect($data['headerAcademicYears'] ?? []);
        $branches = collect($data['headerBranches'] ?? []);
        $currentYear = $years->firstWhere('is_current', true);
        $selectedBranch = request()->integer('branch_id') ? $branches->firstWhere('id', request()->integer('branch_id')) : null;
        $selectedYear = request()->integer('academic_year_id') ? $years->firstWhere('id', request()->integer('academic_year_id')) : null;

        $hasCommunication = collect($data['sidebarGroups'] ?? [])->contains(
            fn (array $group): bool => collect($group['items'] ?? [])->contains(fn (array $item): bool => ($item['key'] ?? null) === 'communication')
        );

        $view->with([
            'headerAcademicYear' => $selectedYear['name'] ?? ($data['academicYear'] ?? ($currentYear['name'] ?? 'No academic year configured')),
            'headerBranch' => $data['branchName'] ?? ($selectedBranch['name'] ?? 'All branches'),
            'notificationCentreUrl' => $hasCommunication
                ? route('school-admin.operations.screen', ['module' => 'communication', 'screen' => 'delivery-history'])
                : route('school-admin.dashboard'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function withSidebarState(View $view, array $data): void
    {
        if (! isset($data['sidebarGroups']) || ! is_array($data['sidebarGroups'])) {
            return;
        }

        $activeKey = $data['activeSidebarKey'] ?? null;
        $path = request()->getPathInfo();

        $groups = collect($data['sidebarGroups'])
            ->map(function (array $group) use ($activeKey, $path): array {
                $group['items'] = collect($group['items'] ?? [])
                    ->map(function (array $item) use ($activeKey, $path): array {
                        $item['hasChildren'] = count($item['children'] ?? []) > 0;
                        $item['isActive'] = ($item['key'] ?? null) === $activeKey;
                        $item['children'] = collect($item['children'] ?? [])
                            ->map(fn (array $child): array => [...$child, 'isActive' => parse_url($child['href'] ?? '', PHP_URL_PATH) === $path])
                            ->all();

                        return $item;
                    })
                    ->all();

                return $group;
            })
            ->all();

        $view->with('sidebarGroups', $groups);
    }
}
