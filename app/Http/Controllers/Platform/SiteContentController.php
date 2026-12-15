<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\PlatformAuditService;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SiteContentController extends Controller
{
    /**
     * Persist website-content edits submitted from Super Admin → Settings.
     * String fields are stored as-is; fields whose config default is an
     * array are submitted as JSON text and decoded (and structure-checked)
     * before saving. Unknown keys are ignored.
     */
    public function update(Request $request, SiteContentService $content, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'values' => ['required', 'array'],
            'values.*' => ['nullable', 'string', 'max:20000'],
        ]);

        $defaults = $content->defaults();
        $values = [];

        foreach ($data['values'] as $key => $raw) {
            if (! array_key_exists($key, $defaults)) {
                continue;
            }

            $raw = (string) ($raw ?? '');

            if (is_array($defaults[$key])) {
                $decoded = json_decode($raw, true);
                if (! is_array($decoded)) {
                    throw ValidationException::withMessages([
                        "values.{$key}" => "The {$key} field must be valid JSON.",
                    ]);
                }
                $values[$key] = $decoded;
            } else {
                $values[$key] = trim($raw);
            }
        }

        $content->setMany($values);
        $audit->record($request, 'platform.site_content.updated', null, ['keys' => array_keys($values)]);

        return back()->with('status', 'Website content updated.');
    }
}
