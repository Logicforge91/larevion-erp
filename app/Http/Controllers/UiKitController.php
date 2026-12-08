<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class UiKitController extends Controller
{
    public function index(): View
    {
        return view('ui-kit');
    }
}
