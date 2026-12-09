<?php

namespace App\Events;

use App\Models\AdmissionApplication;
use App\Models\Student;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StudentAdmitted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public AdmissionApplication $application, public Student $student) {}
}
