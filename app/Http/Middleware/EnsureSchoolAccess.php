<?php

namespace App\Http\Middleware;

use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $school = $request->route('school');
        $user = $request->user();

        abort_unless($user, 401, 'Authentication is required.');
        $school = $school instanceof School ? $school : School::findOrFail($school);
        abort_unless($school && ($user->role === 'super_admin' || (int) $user->school_id === (int) $school->getKey()), 403, 'You are not authorized for this school.');

        return $next($request);
    }
}
