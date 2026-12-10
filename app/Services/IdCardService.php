<?php

namespace App\Services;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class IdCardService
{
    public function __construct(
        private readonly TenantService $tenantFiles,
        private readonly IdCardPdfService $pdf,
    ) {}

    /** @param iterable<Student> $students */
    public function generate(School $school, iterable $students, User $actor): string
    {
        $path = $this->tenantFiles->storagePathForSchool($school, 'id-cards/'.$actor->id.'/'.Str::uuid().'.pdf');
        abort_unless(Storage::disk('local')->put($path, $this->pdf->render($school, $students)), 500, 'The ID card PDF could not be stored.');

        return $path;
    }
}
