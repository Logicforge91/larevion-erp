<?php

namespace App\Support;

class MarketplaceNavigation
{
    public function __construct(private readonly PortalNavigation $navigation) {}

    public function groups(): array
    {
        return $this->navigation->groups('marketplace', request());
    }
}
