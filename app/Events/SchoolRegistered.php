<?php

namespace App\Events;

use App\Models\School;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SchoolRegistered
{
    use Dispatchable, SerializesModels;

    public function __construct(public School $school) {}
}
