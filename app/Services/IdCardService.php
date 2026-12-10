<?php

namespace App\Services;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class IdCardService
{
    public function __construct(private readonly TenantService $tenantFiles) {}

    /** @param iterable<Student> $students */
    public function generate(School $school, iterable $students, User $actor): string
    {
        $cards = [];
        foreach ($students as $student) {
            $cards[] = [
                'name' => $student->full_name,
                'admission_number' => $student->admission_number,
                'class_name' => trim(($student->class_name ?? '').' '.($student->section ?? '')),
            ];
        }
        abort_if($cards === [], 422, 'Select at least one student.');
        $path = $this->tenantFiles->storagePathForSchool($school, 'id-cards/'.$actor->id.'/'.Str::uuid().'.html');
        $html = view('documents.id-cards', ['school' => $school, 'cards' => $cards])->render();
        abort_unless(Storage::disk('local')->put($path, $html), 500, 'The ID card print file could not be stored.');

        return $path;
    }
}
