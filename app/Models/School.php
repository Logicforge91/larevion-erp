<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class School extends Model
{
    protected $fillable = [
        'name',
        'branches_count',
        'students_count',
        'staff_count',
    ];
}
