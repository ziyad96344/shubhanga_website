<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets staff into /admin, and into one area of it when the route names one
 * (`admin:orders`, or `admin:owner` for the owner only). Accounts with
 * two-step sign-in give their code first. Changes are written to the
 * activity log.
 */
class AdminMiddleware
{
    public function handle(Request $request, Closure $next, ?string $area = null): Response
    {
        $user = $request->user();
        if (! $user?->isStaff()) {
            return redirect()->route('admin.login')->with('error', 'Please sign in with an admin account.');
        }

        if ($user->two_factor_secret && $request->session()->get('two_factor') !== $user->id) {
            return redirect()->guest(route('admin.two-factor'));
        }

        abort_if($area && ! ($area === 'owner' ? $user->isAdmin() : $user->canManage($area)), 403, 'Your account does not have access to this part of the admin panel.');

        $response = $next($request);

        // The outer middleware logs the change, once, in the words the person saw.
        if (! $area && ! $request->isMethodSafe() && $done = $request->session()->get('success')) {
            ActivityLog::record($done);
        }

        return $response;
    }
}
