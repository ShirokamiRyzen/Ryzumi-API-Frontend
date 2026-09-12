<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrustRealClientIp
{
    /**
     * Handle an incoming request.
     *
     * Resolves the real client IP address when behind reverse proxies (Caddy, Cloudflare, Nginx)
     * or Hypervisor NAT gateways that might otherwise obscure the real IP with 192.168.x.x.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $realIp = null;

        // 1. Check Cloudflare header
        if ($request->hasHeader('CF-Connecting-IP')) {
            $cfIp = trim($request->header('CF-Connecting-IP'));
            if (filter_var($cfIp, FILTER_VALIDATE_IP)) {
                $realIp = $cfIp;
            }
        }

        // 2. Check X-Real-IP (commonly sent by Caddy / Nginx)
        if (!$realIp && $request->hasHeader('X-Real-IP')) {
            $xRealIp = trim($request->header('X-Real-IP'));
            if (filter_var($xRealIp, FILTER_VALIDATE_IP)) {
                $realIp = $xRealIp;
            }
        }

        // 3. Check X-Forwarded-For chain: extract the original client IP (first public IP)
        if (!$realIp && $request->hasHeader('X-Forwarded-For')) {
            $forwardedIps = explode(',', $request->header('X-Forwarded-For'));
            foreach ($forwardedIps as $ip) {
                $candidate = trim($ip);
                if (filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    $realIp = $candidate;
                    break;
                }
            }
            // Fallback to the very first IP if all are private
            if (!$realIp && !empty($forwardedIps)) {
                $candidate = trim($forwardedIps[0]);
                if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                    $realIp = $candidate;
                }
            }
        }

        // If a real client IP is detected, set it to REMOTE_ADDR
        if ($realIp) {
            $request->server->set('REMOTE_ADDR', $realIp);
        }

        return $next($request);
    }
}
