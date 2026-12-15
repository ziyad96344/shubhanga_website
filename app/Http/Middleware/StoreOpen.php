<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs blocked accounts out, and shows the "back soon" page while maintenance mode is on. */
class StoreOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->blocked_at) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => 'This account is closed. Please contact us.']);
        }

        // Staff still see the whole website, and payments already started are still recorded.
        $open = ! config('site.maintenance') || $request->user()?->isStaff()
            || $request->is('admin', 'admin/*', 'login', 'logout', 'webhooks/*', 'up', 'checkout/pay/*');

        return $open ? $next($request) : response()->view('maintenance', status: 503)->header('Retry-After', '3600');
    }
}
