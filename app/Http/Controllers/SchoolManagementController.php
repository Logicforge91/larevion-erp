<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class SchoolManagementController extends Controller
{
    public function index(): View
    {
        return view('schools.index');
    }
}
