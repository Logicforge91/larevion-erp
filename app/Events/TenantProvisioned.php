<?php

namespace App\Events;

use App\Models\School;
use App\Models\Tenant;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TenantProvisioned
{
    use Dispatchable, SerializesModels;

    public function __construct(public Tenant $tenant, public School $school) {}
}
