<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AntiDebuggerMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Only enable in production environment
        if (config('app.env') !== 'production' && !app()->environment('production')) {
            return $next($request);
        }

        // 2. Exclude API routes and JSON requests
        if ($request->is('api/*') || $request->wantsJson()) {
            return $next($request);
        }

        $response = $next($request);

        // 3. Inject anti-debugger into HTML web responses if not already present
        if ($response instanceof \Illuminate\Http\Response || method_exists($response, 'getContent')) {
            $contentType = $response->headers->get('Content-Type');
            if ($contentType === null || str_contains(strtolower($contentType), 'text/html')) {
                $content = $response->getContent();
                
                if (is_string($content) && !str_contains($content, 'data-anti-debugger')) {
                    $script = view('partials.anti-debugger')->render();

                    if (str_contains($content, '</head>')) {
                        $content = str_replace('</head>', $script . "\n</head>", $content);
                    } elseif (str_contains($content, '</body>')) {
                        $content = str_replace('</body>', $script . "\n</body>", $content);
                    } else {
                        $content .= $script;
                    }

                    $response->setContent($content);
                }
            }
        }

        return $response;
    }
}
