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
     * Get all available locales dynamically based on lang/*.json files.
     *
     * @return array<string>
     */
    public static function getAllowedLocales(): array
    {
        $locales = ['en'];
        $langPath = base_path('lang');

        if (is_dir($langPath)) {
            $files = glob($langPath . '/*.json');
            if ($files) {
                foreach ($files as $file) {
                    $code = strtolower(pathinfo($file, PATHINFO_FILENAME));
                    if ($code && !in_array($code, $locales, true)) {
                        $locales[] = $code;
                    }
                }
            }
        }

        return $locales;
    }

    /**
     * Switch application language locale.
     *
     * @param Request $request
     * @param string $locale
     * @return JsonResponse|RedirectResponse
     */
    public function switch(Request $request, string $locale): JsonResponse|RedirectResponse
    {
        $allowedLocales = self::getAllowedLocales();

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
