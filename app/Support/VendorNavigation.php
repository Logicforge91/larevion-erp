<?php

namespace App\Support;

class VendorNavigation
{
    public function __construct(private readonly PortalNavigation $navigation) {}

    public function visibleGroups(): array
    {
        return $this->navigation->groups('vendor', request());
    }
}
