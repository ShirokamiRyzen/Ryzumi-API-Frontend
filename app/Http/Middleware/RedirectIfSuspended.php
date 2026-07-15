<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfSuspended
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->is_suspended) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $msg = 'Your account has been suspended.';
                if ($user->suspended_note) {
                    $msg .= ' Reason: ' . $user->suspended_note;
                }

                return redirect()->route('login')->withErrors([
                    'login' => $msg,
                ]);
            }
        }

        return $next($request);
    }
}
