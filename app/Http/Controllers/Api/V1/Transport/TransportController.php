<?php

namespace App\Http\Controllers\Api\V1\Transport;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\TransportService;
use App\Support\TransportWorkspace;
use Illuminate\Http\Request;

abstract class TransportController extends Controller
{
    use RespondsWithApi;

    public function __construct(
        protected readonly TransportService $transport,
        protected readonly TransportWorkspace $workspace,
    ) {}

    protected function school(Request $request): School
    {
        return $this->workspace->schoolFor($request);
    }
}
