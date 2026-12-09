<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Models\School;
use App\Services\SchoolAdmin\ReportService;
use Illuminate\Http\Request;

class ReportController extends ApiController
{
    public function index(School $school): array
    {
        return [
            'data' => [
                'school_id' => $school->getKey(),
                'categories' => ReportService::CATEGORIES,
                'filters' => ['date_from', 'date_to', 'academic_year_id', 'branch_id', 'class_name', 'section'],
                'formats' => ['preview', 'print', 'csv', 'xlsx', 'pdf'],
            ],
        ];
    }

    public function show(Request $request, School $school, string $category, ReportService $reports): array
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'academic_year_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'section' => ['nullable', 'string', 'max:30'],
        ]);

        return ['data' => $reports->summary($school, $category)];
    }
}
