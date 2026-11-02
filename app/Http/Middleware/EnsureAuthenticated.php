<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'حساب کاربری شما فعال نیست. در صورت نیاز با مدیر سیستم تماس بگیرید.',
            ]);
        }

        // The database-backed version survives session restores. A valid Remember Me
        // cookie is also invalidated on security-sensitive changes by rotating the
        // user's remember token in the same transaction.
        $sessionVersion = $request->session()->get('auth_version');
        if ($sessionVersion === null) {
            // Supports Laravel's normal recaller flow, which restores the user but
            // starts a fresh session without the marker.
            $request->session()->put('auth_version', $user->auth_version);
        } elseif ((int) $sessionVersion !== (int) $user->auth_version) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'لطفاً برای ادامه دوباره وارد شوید.',
            ]);
        }

        return $next($request);
    }
}
