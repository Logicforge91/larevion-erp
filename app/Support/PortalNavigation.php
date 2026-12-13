<?php

namespace App\Support;

use App\Services\MenuService;
use Illuminate\Http\Request;

class PortalNavigation
{
    public function __construct(private readonly MenuService $menuService) {}

    /** @return list<array{label: string, items: array}> */
    public function groups(string $portal, Request $request): array
    {
        return $this->menuService->getPortalNavigation($portal, $request);
    }
}
