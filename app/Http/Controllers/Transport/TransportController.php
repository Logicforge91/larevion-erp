<?php

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\TransportService;
use App\Support\TransportWorkspace;
use Illuminate\Http\Request;

abstract class TransportController extends Controller
{
    public function __construct(
        protected readonly TransportService $transport,
        protected readonly TransportWorkspace $workspace,
    ) {}

    protected function school(Request $request): School
    {
        return $this->workspace->schoolFor($request);
    }
}
