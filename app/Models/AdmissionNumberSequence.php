<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdmissionNumberSequence extends Model
{
    protected $fillable = ['school_id', 'year', 'last_application_number', 'last_student_number'];

    protected function casts(): array
    {
        return ['year' => 'integer', 'last_application_number' => 'integer', 'last_student_number' => 'integer'];
    }
}
