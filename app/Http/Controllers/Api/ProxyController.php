<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BackendConfig;
use App\Models\Statistic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProxyController extends Controller
{
    /**
     * Proxy request to active backend node.
     */
    public function proxy(Request $request, $any = '')
    {
        $startTime = microtime(true);
        // 1. Get the active backend node config
        $node = BackendConfig::where('is_active', true)->first();
        if (!$node) {
            return response()->json([
                'success' => false,
                'message' => 'No active backend node configured.'
            ], 503);
        }

        // 2. Build target URL
        // Ensure path starts with api/
        $path = $any;
        if (!str_starts_with($path, 'api/')) {
            $path = 'api/' . $path;
        }
        $targetUrl = rtrim($node->api_url, '/') . '/' . $path;

        // Bypasses check for system config/status routes
        $isSystemRoute = str_contains($path, 'api-route-list') || str_contains($path, 'stats');

        if (!$isSystemRoute) {
            $clientIp = $request->ip();

            // Enforce Blacklist Check
            $isBlacklisted = \Illuminate\Support\Facades\Cache::remember('ip_blacklisted_' . str_replace(':', '_', $clientIp), 86400, function() use ($clientIp) {
                return \App\Models\BlacklistedIp::where('ip_address', $clientIp)->exists();
            });

            if ($isBlacklisted) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access Denied: Your IP address (' . $clientIp . ') has been blacklisted.'
                ], 403);
            }

            // Get user data by Session or IP Whitelist Cache
            $userData = null;
            if (auth()->check()) {
                $user = auth()->user();
                $userData = [
                    'id' => $user->id,
                    'username' => $user->username,
                    'plan_name' => $user->plan ? $user->plan->name : 'Free',
                    'role' => $user->role,
                    'plan_id' => $user->plan_id,
                    'plan_expired_at' => $user->plan_expired_at ? $user->plan_expired_at->toIso8601String() : null,
                    'effective_limit_per_minute' => $user->getEffectiveLimitPerMinute(),
                    'effective_limit_per_day' => $user->getEffectiveLimitPerDay(),
                ];
            } else {
                $clientIp = $request->ip();
                $cacheKey = 'ip_auth_' . str_replace(':', '_', $clientIp);
                
                $userData = \Illuminate\Support\Facades\Cache::remember($cacheKey, 86400, function() use ($clientIp) {
                    $userIp = \App\Models\UserIp::where('ip_address', $clientIp)->with('user.plan')->first();
                    if (!$userIp || !$userIp->user) {
                        return null;
                    }
                    $user = $userIp->user;
                    return [
                        'id' => $user->id,
                        'username' => $user->username,
                        'plan_name' => $user->plan ? $user->plan->name : 'Free',
                        'role' => $user->role,
                        'plan_id' => $user->plan_id,
                        'plan_expired_at' => $user->plan_expired_at ? $user->plan_expired_at->toIso8601String() : null,
                        'effective_limit_per_minute' => $user->getEffectiveLimitPerMinute(),
                        'effective_limit_per_day' => $user->getEffectiveLimitPerDay(),
                    ];
                });
            }

            if (!$userData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized IP Address: ' . $request->ip() . '. Please whitelist this IP in your account first.'
                ], 403);
            }

            // Enforce role check
            if ($userData['role'] != 1) { // Admin has no restrictions
                // Check subscription expiration
                $isExpired = false;
                if ($userData['plan_expired_at']) {
                    $isExpired = now()->greaterThan(\Carbon\Carbon::parse($userData['plan_expired_at']));
                }

                if ($isExpired) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Your subscription plan has expired.'
                    ], 403);
                }

                // Check category permissions
                $category = $this->getCategoryForPath($node, $path);
                if ($category) {
                    $restrictedPlans = \Illuminate\Support\Facades\Cache::remember('cat_plans_' . $category, 86400, function() use ($category) {
                        return \App\Models\CategoryPlan::where('category', $category)->pluck('plan_id')->toArray();
                    });

                    if (!empty($restrictedPlans)) {
                        if (!in_array($userData['plan_id'], $restrictedPlans)) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Access Denied: Your plan does not have access to "' . $category . '" category endpoints. Please upgrade your plan.'
                            ], 403);
                        }
                    }
                }

                // Enforce Daily Quota
                $dailyLimit = $userData['effective_limit_per_day'];
                if ($dailyLimit > 0) {
                    $dailyKey = 'user_daily_reqs_' . $userData['id'] . '_' . date('Y-m-d');
                    $dailyCount = \Illuminate\Support\Facades\Cache::get($dailyKey, 0);
                    if ($dailyCount >= $dailyLimit) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Daily API request quota reached (' . $dailyLimit . ' reqs/day).'
                        ], 429);
                    }
                    \Illuminate\Support\Facades\Cache::put($dailyKey, $dailyCount + 1, now()->addDay());
                }

                // Enforce Per-Minute Rate Limit
                $minLimit = $userData['effective_limit_per_minute'];
                if ($minLimit > 0) {
                    $minuteKey = 'user_min_reqs_' . $userData['id'] . '_' . floor(time() / 60);
                    $minuteCount = \Illuminate\Support\Facades\Cache::get($minuteKey, 0);
                    if ($minuteCount >= $minLimit) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Rate limit exceeded (' . $minLimit . ' reqs/min).'
                        ], 429);
                    }
                    \Illuminate\Support\Facades\Cache::put($minuteKey, $minuteCount + 1, 60);
                }
            }
        }

        // 3. Prepare HTTP headers
        $headers = [
            'x-api-key' => $node->api_key,
            'Accept' => $request->header('Accept', 'application/json'),
        ];
        if ($request->hasHeader('Content-Type')) {
            $headers['Content-Type'] = $request->header('Content-Type');
        }

        $method = $request->method();
        $queryParams = $request->query();
        $hasFiles = !empty($request->allFiles());
        try {
            if ($hasFiles) {
                // For files/multipart data, we use attach()
                // Guzzle automatically sets content type with correct boundary, so we remove manual content-type header
                $pendingRequest = Http::withoutVerifying()
                    ->withHeaders(collect($headers)->except('Content-Type')->toArray())
                    ->timeout(60); // higher timeout for file uploads

                // Attach files
                foreach ($request->allFiles() as $name => $file) {
                    if (is_array($file)) {
                        foreach ($file as $subFile) {
                            $pendingRequest->attach(
                                $name . '[]',
                                file_get_contents($subFile->getRealPath()),
                                $subFile->getClientOriginalName()
                            );
                        }
                    } else {
                        $pendingRequest->attach(
                            $name,
                            file_get_contents($file->getRealPath()),
                            $file->getClientOriginalName()
                        );
                    }
                }

                // Attach other inputs
                $postData = collect($request->all())->except(array_keys($request->allFiles()))->toArray();
                foreach ($postData as $key => $value) {
                    if (is_array($value)) {
                        foreach ($value as $subVal) {
                            $pendingRequest->attach($key . '[]', $subVal);
                        }
                    } else {
                        $pendingRequest->attach($key, $value);
                    }
                }

                $response = $pendingRequest->send($method, $targetUrl, [
                    'query' => $queryParams,
                    'multipart' => []
                ]);
            } else {
                // Non-multipart requests (GET, JSON, urlencoded POST, etc.)
                $response = Http::withoutVerifying()
                    ->withHeaders($headers)
                    ->timeout(30)
                    ->send($method, $targetUrl, [
                        'query' => $queryParams,
                        'body' => $request->getContent()
                    ]);
            }

            // Calculate request duration
            $duration = (int) round((microtime(true) - $startTime) * 1000);

            // Log API request to storage/logs/api-access.log (morgan style)
            if (!$isSystemRoute) {
                try {
                    $logFile = storage_path('logs/api-access.log');
                    $timestamp = date('Y-m-d H:i:s');
                    $userStr = $userData ? ($userData['username'] ?? 'User ID ' . $userData['id']) . ' [' . ($userData['plan_name'] ?? 'Free') . ']' : 'guest';
                    $logLine = sprintf(
                        "[%s] %s %s %d %dms - %s (%s)\n",
                        $timestamp,
                        $method,
                        '/' . ltrim($any, '/'),
                        $response->status(),
                        $duration,
                        $request->ip(),
                        $userStr
                    );
                    file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
                } catch (\Exception $exLog) {
                    Log::error('Proxy API logging to file failed: ' . $exLog->getMessage());
                }
            }

            // 4. Update request stats on hit (any forwarded response status)
            try {
                $stats = Statistic::first();
                if ($stats) {
                    $nowWib = now('Asia/Jakarta');
                    $lastUpdateWib = $stats->updated_at ? $stats->updated_at->timezone('Asia/Jakarta') : null;
                    if ($lastUpdateWib && $lastUpdateWib->format('Y-m-d') !== $nowWib->format('Y-m-d')) {
                        $stats->daily_requests = 0;
                    }
                    $stats->total_requests++;
                    $stats->daily_requests++;
                    $stats->save();
                }
            } catch (\Exception $e) {
                Log::error('Proxy stats increment failed: ' . $e->getMessage());
            }

            // 5. Construct response to return to client
            $laravelResponse = response($response->body(), $response->status());

            $excludeHeaders = [
                'connection',
                'transfer-encoding',
                'content-length',
                'content-encoding',
                'host',
                'server',
                'date',
                'x-powered-by',
            ];

            foreach ($response->headers() as $name => $values) {
                if (!in_array(strtolower($name), $excludeHeaders)) {
                    $laravelResponse->header($name, implode(', ', $values));
                }
            }

            return $laravelResponse;

        } catch (\Exception $e) {
            Log::error('Proxy request failed: ' . $e->getMessage());

            // Log failed request to api-access.log
            if (!$isSystemRoute) {
                try {
                    $logFile = storage_path('logs/api-access.log');
                    $timestamp = date('Y-m-d H:i:s');
                    $duration = (int) round((microtime(true) - $startTime) * 1000);
                    $userStr = $userData ? ($userData['username'] ?? 'User ID ' . $userData['id']) . ' [' . ($userData['plan_name'] ?? 'Free') . ']' : 'guest';
                    $logLine = sprintf(
                        "[%s] %s %s %d %dms - %s (%s) [Connection Failed]\n",
                        $timestamp,
                        $method,
                        '/' . ltrim($any, '/'),
                        502,
                        $duration,
                        $request->ip(),
                        $userStr
                    );
                    file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
                } catch (\Exception $exLog) {
                    Log::error('Proxy API error logging to file failed: ' . $exLog->getMessage());
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to connect to the backend server.',
                'error' => $e->getMessage()
            ], 502);
        }
    }

    /**
     * Resolve category for dynamic path based on Swagger definitions.
     */
    protected function getCategoryForPath($node, $path)
    {
        // Ensure path starts with /
        $path = '/' . ltrim($path, '/');
        // Ensure path has /api/ prefix
        if (!str_starts_with($path, '/api/')) {
            $path = '/api/' . ltrim($path, '/');
        }

        $cacheKey = 'swagger_data_' . $node->id;
        $swagger = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if (empty($swagger)) {
            try {
                $response = Http::timeout(5)
                    ->withoutVerifying()
                    ->withHeaders(['x-api-key' => $node->api_key])
                    ->get($node->api_url . '/api/misc/api-route-list');
                if ($response->successful()) {
                    $swagger = $response->json();
                    \Illuminate\Support\Facades\Cache::put($cacheKey, $swagger, 60);
                }
            } catch (\Exception $e) {
                Log::error('Proxy tag resolver fetch error: ' . $e->getMessage());
            }
        }

        if (isset($swagger['paths'])) {
            // 1. Direct match
            if (isset($swagger['paths'][$path])) {
                foreach ($swagger['paths'][$path] as $method => $details) {
                    if (isset($details['tags']) && is_array($details['tags']) && !empty($details['tags'])) {
                        return $details['tags'][0];
                    }
                }
            }

            // 2. Pattern match (for dynamic routes like /api/stalk/github/{username})
            foreach ($swagger['paths'] as $swaggerPath => $methods) {
                $pattern = preg_replace('/\{[a-zA-Z0-9_]+\}/', '[^/]+', $swaggerPath);
                $pattern = '#^' . $pattern . '$#';
                if (preg_match($pattern, $path)) {
                    foreach ($methods as $method => $details) {
                        if (isset($details['tags']) && is_array($details['tags']) && !empty($details['tags'])) {
                            return $details['tags'][0];
                        }
                    }
                }
            }
        }

        return null;
    }
}
