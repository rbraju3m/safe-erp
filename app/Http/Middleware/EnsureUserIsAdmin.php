<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Only users with type 'Admin' may pass. Put it on every route that creates, edits,
 * deactivates, restores or deletes financial records. The views already hide those
 * buttons from other users; this stops the request itself.
 */
class EnsureUserIsAdmin
{
    public function handle($request, Closure $next)
    {
        if (Auth::check() && Auth::user()->type === 'Admin') {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Only an Admin can do this.');
        }

        Session::flash('danger', 'Only an Admin can do this.');
        return redirect()->route('admin-dashboard');
    }
}
