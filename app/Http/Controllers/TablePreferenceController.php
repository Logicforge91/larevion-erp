<?php

namespace App\Http\Controllers;

use App\Services\TablePreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TablePreferenceController extends Controller
{
    public function store(Request $request, string $table, TablePreferenceService $preferences): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'state' => ['required', 'array'],
            'state.search' => ['nullable', 'string', 'max:100'],
            'state.status' => ['nullable', 'string', 'max:40'],
            'state.branch' => ['nullable', 'string', 'max:150'],
            'state.plan' => ['nullable', 'string', 'max:120'],
            'state.sort' => ['nullable', Rule::in(['name', 'students', 'plan', 'status', 'updated'])],
            'state.direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'state.per_page' => ['nullable', Rule::in(['10', '25', '50', '100', 10, 25, 50, 100])],
            'state.columns' => ['nullable', 'array'],
            'state.columns.*' => ['string', Rule::in(['name', 'branch', 'students', 'plan', 'status', 'updated'])],
        ]);

        $preferences->save(
            $request->user(),
            $table,
            trim($data['name']),
            $data['state'],
            $data['state']['columns'] ?? null,
        );

        return back()->with('status', "Saved table view \"{$data['name']}\".");
    }

    public function destroy(Request $request, string $table, string $key, TablePreferenceService $preferences): RedirectResponse
    {
        $preferences->forget($request->user(), $table, $key);

        return back()->with('status', 'Saved table view removed.');
    }
}
