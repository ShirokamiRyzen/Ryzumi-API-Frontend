<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class LanguageController extends Controller
{
    /**
     * Switch application language locale.
     *
     * @param Request $request
     * @param string $locale
     * @return JsonResponse|RedirectResponse
     */
    public function switch(Request $request, string $locale): JsonResponse|RedirectResponse
    {
        $allowedLocales = ['en', 'id'];

        if (in_array($locale, $allowedLocales, true)) {
            Session::put('locale', $locale);
            App::setLocale($locale);
        }

        $cookie = cookie()->forever('locale', $locale);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'locale' => $locale,
            ])->withCookie($cookie);
        }

        return redirect()->back()->withCookie($cookie);
    }
}
