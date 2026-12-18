<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PlatformAuditService
{
    public function __construct(private readonly AuditActivityService $activities) {}

    public function record(Request $request, string $action, ?Model $entity = null, array $metadata = []): AuditLog
    {
        return $this->activities->recordFromRequest($request, $action, $entity, $metadata);
    }
}
