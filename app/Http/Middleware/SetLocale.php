<?php

namespace App\Http\Middleware;

use App\Http\Controllers\LanguageController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('locale', Session::get('locale', config('app.locale', 'en')));

        $allowedLocales = LanguageController::getAllowedLocales();
        if (! in_array($locale, $allowedLocales, true)) {
            $locale = 'en';
        }

        Session::put('locale', $locale);
        App::setLocale($locale);

        return $next($request);
    }
}
