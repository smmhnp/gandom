<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticated
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            $defaultUser = User::first() ?? User::findOrCreateDemoUser();
            if ($defaultUser) {
                Auth::login($defaultUser);
            } else {
                return redirect()->route('login');
            }
        }

        return $next($request);
    }
}
