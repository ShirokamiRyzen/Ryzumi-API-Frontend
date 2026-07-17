<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BackendConfig;
use App\Models\BlacklistedIp;
use App\Models\CategoryPlan;
use App\Models\Statistic;
use App\Models\UserIp;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProxyController extends Controller
{
    /**
     * Proxy request to active backend node.
     */
    public function proxy(Request $request, string $any = ''): JsonResponse|Response
    {
        @set_time_limit(0);
        $startTime = microtime(true);

        // 1. Get all active backend node configs (cached as arrays to prevent serialization errors)
        $nodesData = Cache::remember('active_backend_nodes_v2', 3600, function () {
            return BackendConfig::where('is_active', true)->get()->toArray();
        });

        if (empty($nodesData)) {
            return response()->json([
                'success' => false,
                'message' => 'No active backend node configured.'
            ], 503);
        }

        // Hydrate raw arrays back to BackendConfig models
        $nodes = collect($nodesData)->map(function ($attributes) {
            $model = new BackendConfig();
            $model->forceFill($attributes);
            $model->exists = true;
            return $model;
        });

        $path = str_starts_with($any, 'api/') ? $any : 'api/' . $any;
        $isSystemRoute = str_contains($path, 'api-route-list') || str_contains($path, 'stats');

        $lastResult = null;

        foreach ($nodes as $node) {
            // 2. Build target URL for this specific node
            $targetUrl = rtrim($node->api_url, '/') . '/' . $path;

            $userData = null;
            if (!$isSystemRoute) {
                // 2a. Authorize client
                $authResult = $this->authorizeClient($request, $node, $path);
                if ($authResult instanceof JsonResponse) {
                    // Client authorization denial (e.g. 403, 429) is returned immediately
                    return $authResult;
                }
                $userData = $authResult;
            }

            // Intercept direct uploader request if S3 config is active
            if (preg_match('#^api/uploader/([a-z0-9-]+)$#', $path, $matches)) {
                $s3Name = $matches[1];
                $s3ConfigData = Cache::rememberForever('s3_config_' . $s3Name, function () use ($s3Name) {
                    $config = \App\Models\S3Config::where('name', $s3Name)->where('is_active', true)->first();
                    return $config ? $config->toArray() : null;
                });
                if ($s3ConfigData) {
                    return $this->handleDirectS3Upload($request, (object) $s3ConfigData, $any, $userData, $startTime);
                }
            }

            // 3. Forward request to this backend node
            $response = $this->forwardRequest($request, $node, $targetUrl, $path, $any, $isSystemRoute, $userData, $startTime);
            $lastResult = $response;

            // If the response status is successful or a client error (< 500), we return it immediately.
            // Only 5xx server errors or connection failures (502) will trigger failover.
            if ($response->status() < 500) {
                return $response;
            }

            // Log::warning("Backend Node '{$node->name}' failed with status {$response->status()}. Trying next node...");
        }

        // If all nodes failed (returned >= 500 or threw connection errors), we return the last failed response.
        return $lastResult;
    }

    /**
     * Authorize the client: blacklist check, IP/session auth, subscription, category, and rate limits.
     *
     * @return array|JsonResponse User data array on success, or a JsonResponse on denial.
     */
    private function authorizeClient(Request $request, BackendConfig $node, string $path): array|JsonResponse
    {
        $clientIp = $request->ip();

        // Blacklist check
        $isBlacklisted = Cache::remember('ip_blacklisted_' . str_replace(':', '_', $clientIp), 86400, function () use ($clientIp) {
            return BlacklistedIp::where('ip_address', $clientIp)->exists();
        });
        if ($isBlacklisted) {
            return response()->json([
                'success' => false,
                'message' => 'Access Denied: Your IP address (' . $clientIp . ') has been blacklisted.'
            ], 403);
        }

        // Resolve user data from session or IP whitelist cache
        $userData = $this->resolveUserData($request);
        if (!$userData) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized IP Address: ' . $clientIp . '. Please whitelist this IP in your account first.'
            ], 403);
        }

        // Email verification check
        if (empty($userData['email_verified_at'])) {
            return response()->json([
                'success' => false,
                'message' => 'Access Denied: Your email address has not been verified. Please verify your email first.'
            ], 403);
        }

        // Plan assignment check
        if ($userData['role'] != 1 && empty($userData['plan_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Access Denied: No active subscription plan is assigned to your account.'
            ], 403);
        }

        // Suspend check
        if (!empty($userData['is_suspended'])) {
            $msg = 'Access Denied: Your account has been suspended.';
            if (!empty($userData['suspended_note'])) {
                $msg .= ' Reason: ' . $userData['suspended_note'];
            }
            return response()->json([
                'success' => false,
                'message' => $msg
            ], 403);
        }

        // Admins bypass all further checks
        if ($userData['role'] == 1) {
            return $userData;
        }

        // Subscription expiration
        if ($userData['plan_expired_at'] && now()->greaterThan(Carbon::parse($userData['plan_expired_at']))) {
            return response()->json([
                'success' => false,
                'message' => 'Your subscription plan has expired.'
            ], 403);
        }

        // Category permissions
        $categoryDenied = $this->checkCategoryPermission($node, $path, $userData);
        if ($categoryDenied) {
            return $categoryDenied;
        }

        // Rate limits
        $rateLimitDenied = $this->checkRateLimits($userData);
        if ($rateLimitDenied) {
            return $rateLimitDenied;
        }

        return $userData;
    }

    /**
     * Resolve user data from authenticated session or whitelisted IP cache.
     */
    private function resolveUserData(Request $request): ?array
    {
        if (auth()->check()) {
            $user = auth()->user();
            return [
                'id' => $user->id,
                'username' => $user->username,
                'plan_name' => $user->plan ? $user->plan->name : 'Free',
                'role' => $user->role,
                'plan_id' => $user->plan_id,
                'plan_expired_at' => $user->plan_expired_at ? $user->plan_expired_at->toIso8601String() : null,
                'effective_limit_per_minute' => $user->getEffectiveLimitPerMinute(),
                'effective_limit_per_day' => $user->getEffectiveLimitPerDay(),
                'is_suspended' => $user->is_suspended,
                'suspended_note' => $user->suspended_note,
                'email_verified_at' => $user->email_verified_at ? $user->email_verified_at->toIso8601String() : null,
            ];
        }

        $clientIp = $request->ip();
        $cacheKey = 'ip_auth_' . str_replace(':', '_', $clientIp);

        return Cache::remember($cacheKey, 86400, function () use ($clientIp) {
            $userIp = UserIp::where('ip_address', $clientIp)->with('user.plan')->first();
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
                'is_suspended' => $user->is_suspended,
                'suspended_note' => $user->suspended_note,
                'email_verified_at' => $user->email_verified_at ? $user->email_verified_at->toIso8601String() : null,
            ];
        });
    }

    /**
     * Check if user's plan has access to the requested endpoint category.
     */
    private function checkCategoryPermission(BackendConfig $node, string $path, array $userData): ?JsonResponse
    {
        $category = $this->getCategoryForPath($node, $path);
        if (!$category) {
            return null;
        }

        $restrictedPlans = Cache::remember('cat_plans_' . $category, 86400, function () use ($category) {
            return CategoryPlan::where('category', $category)->pluck('plan_id')->toArray();
        });

        if (!empty($restrictedPlans) && !in_array($userData['plan_id'], $restrictedPlans)) {
            return response()->json([
                'success' => false,
                'message' => 'Access Denied: Your plan does not have access to "' . $category . '" category endpoints. Please upgrade your plan.'
            ], 403);
        }

        return null;
    }

    /**
     * Enforce daily quota and per-minute rate limits.
     */
    private function checkRateLimits(array $userData): ?JsonResponse
    {
        // Daily Quota
        $dailyLimit = $userData['effective_limit_per_day'];
        if ($dailyLimit > 0) {
            $dailyKey = 'user_daily_reqs_' . $userData['id'] . '_' . date('Y-m-d');
            $dailyCount = Cache::get($dailyKey, 0);

            if ($dailyCount >= $dailyLimit) {
                $cooldownSeconds = now()->endOfDay()->diffInSeconds(now());
                $hours = floor($cooldownSeconds / 3600);
                $minutes = floor(($cooldownSeconds % 3600) / 60);
                $seconds = $cooldownSeconds % 60;

                if ($hours > 0) {
                    $timeString = $hours . 'h ' . $minutes . 'm';
                } elseif ($minutes > 0) {
                    $timeString = $minutes . 'm ' . $seconds . 's';
                } else {
                    $timeString = $seconds . 's';
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Daily API request quota reached (' . $dailyLimit . ' reqs/day). Quota resets in ' . $timeString . '.',
                    'cooldown' => $cooldownSeconds
                ], 429);
            }

            Cache::put($dailyKey, $dailyCount + 1, now()->addDay());
        }

        // Per-Minute Rate Limit
        $minLimit = $userData['effective_limit_per_minute'];
        if ($minLimit > 0) {
            $minuteKey = 'user_min_reqs_' . $userData['id'] . '_' . floor(time() / 60);
            $minuteCount = Cache::get($minuteKey, 0);

            if ($minuteCount >= $minLimit) {
                $cooldownSeconds = 60 - (time() % 60);
                return response()->json([
                    'success' => false,
                    'message' => 'Rate limit exceeded (' . $minLimit . ' reqs/min). Please try again in ' . $cooldownSeconds . ' seconds.',
                    'cooldown' => $cooldownSeconds
                ], 429);
            }

            Cache::put($minuteKey, $minuteCount + 1, 60);
        }

        return null;
    }

    /**
     * Forward the incoming request to the backend node and return the response.
     */
    private function forwardRequest(
        Request $request,
        BackendConfig $node,
        string $targetUrl,
        string $path,
        string $any,
        bool $isSystemRoute,
        ?array $userData,
        float $startTime
    ): JsonResponse|Response {
        $headers = [
            'x-api-key' => $node->api_key,
            'Accept' => $request->header('Accept', 'application/json'),
        ];
        if ($request->hasHeader('Content-Type')) {
            $headers['Content-Type'] = $request->header('Content-Type');
        }

        $method = $request->method();
        $queryParams = $request->query();

        try {
            $response = $this->sendBackendRequest($request, $headers, $method, $targetUrl, $queryParams);

            $duration = (int) round((microtime(true) - $startTime) * 1000);

            // Log API request
            if (!$isSystemRoute) {
                $this->logApiAccess($method, $any, $response->status(), $duration, $request->ip(), $userData);
            }

            // Update request stats
            $this->incrementStats();

            // Construct response
            return $this->buildClientResponse($response, $any);

        } catch (\Exception $e) {
            Log::error('Proxy request failed: ' . $e->getMessage());

            if (!$isSystemRoute) {
                $duration = (int) round((microtime(true) - $startTime) * 1000);
                $this->logApiAccess($method, $any, 502, $duration, $request->ip(), $userData, true);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to connect to the backend server.',
                'error' => $e->getMessage()
            ], 502);
        }
    }

    /**
     * Send the actual HTTP request to the backend node.
     */
    private function sendBackendRequest(Request $request, array $headers, string $method, string $targetUrl, array $queryParams): \Illuminate\Http\Client\Response
    {
        $hasFiles = !empty($request->allFiles());

        if ($hasFiles) {
            $filteredHeaders = collect($headers)->filter(function ($value, $key) {
                return strtolower($key) !== 'content-type';
            })->toArray();

            $pendingRequest = Http::withoutVerifying()
                ->withHeaders($filteredHeaders)
                ->timeout(0);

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

            return $pendingRequest->send($method, $targetUrl, [
                'query' => $queryParams
            ]);
        }

        // Non-multipart requests
        return Http::withoutVerifying()
            ->withHeaders($headers)
            ->timeout(0)
            ->send($method, $targetUrl, [
                'query' => $queryParams,
                'body' => $request->getContent()
            ]);
    }

    /**
     * Log API access to storage/logs/api-access.log (morgan style).
     */
    private function logApiAccess(string $method, string $any, int $status, int $duration, string $ip, ?array $userData, bool $connectionFailed = false): void
    {
        try {
            $logFile = storage_path('logs/api-access.log');
            $timestamp = date('Y-m-d H:i:s');
            $userStr = $userData ? ($userData['username'] ?? 'User ID ' . $userData['id']) . ' [' . ($userData['plan_name'] ?? 'Free') . ']' : 'guest';
            $suffix = $connectionFailed ? ' [Connection Failed]' : '';
            $logLine = sprintf(
                "[%s] %s %s %d %dms - %s (%s)%s\n",
                $timestamp,
                $method,
                '/' . ltrim($any, '/'),
                $status,
                $duration,
                $ip,
                $userStr,
                $suffix
            );
            file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
        } catch (\Exception $e) {
            Log::error('Proxy API logging to file failed: ' . $e->getMessage());
        }
    }

    /**
     * Increment global request statistics with day-rollover check.
     */
    private function incrementStats(): void
    {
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
    }

    /**
     * Build the Laravel response from the backend HTTP response, forwarding headers.
     */
    private function buildClientResponse(\Illuminate\Http\Client\Response $response, string $path = ''): Response
    {
        $body = $response->body();

        // If it's the api-route-list endpoint, decode and remove the api-route-list and stats paths
        if (str_contains($path, 'api-route-list')) {
            $data = $response->json();
            if (isset($data['paths']) && is_array($data['paths'])) {
                foreach ($data['paths'] as $routePath => $methods) {
                    if (str_contains($routePath, 'api-route-list') || str_contains($routePath, 'stats')) {
                        unset($data['paths'][$routePath]);
                    }
                }
                $body = json_encode($data);
            }
        }

        $laravelResponse = response($body, $response->status());

        $excludeHeaders = [
            'connection', 'transfer-encoding', 'content-length',
            'content-encoding', 'host', 'server', 'date', 'x-powered-by',
        ];

        foreach ($response->headers() as $name => $values) {
            if (!in_array(strtolower($name), $excludeHeaders)) {
                $laravelResponse->header($name, implode(', ', $values));
            }
        }

        return $laravelResponse;
    }

    /**
     * Resolve category for dynamic path based on Swagger definitions.
     */
    protected function getCategoryForPath(BackendConfig $node, string $path): ?string
    {
        // Ensure path starts with /
        $path = '/' . ltrim($path, '/');
        // Ensure path has /api/ prefix
        if (!str_starts_with($path, '/api/')) {
            $path = '/api/' . ltrim($path, '/');
        }

        $cacheKey = 'swagger_data_' . $node->id;
        $swagger = Cache::get($cacheKey);
        if (empty($swagger)) {
            try {
                $response = Http::timeout(5)
                    ->withoutVerifying()
                    ->withHeaders(['x-api-key' => $node->api_key])
                    ->get($node->api_url . '/api/misc/api-route-list');
                if ($response->successful()) {
                    $swagger = $response->json();
                    Cache::put($cacheKey, $swagger, 60);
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

    /**
     * Handle S3 uploads directly from the frontend to bypass node/multer compatibility errors.
     */
    private function handleDirectS3Upload(Request $request, object $s3Config, string $any, ?array $userData, float $startTime): JsonResponse
    {
        if (!$request->hasFile('file') && !$request->hasFile('FILE')) {
            return response()->json([
                'error' => 'No file uploaded'
            ], 400);
        }

        $file = $request->file('file') ?? $request->file('FILE');
        if (!$file->isValid()) {
            return response()->json([
                'error' => 'Uploaded file is invalid: ' . $file->getErrorMessage()
            ], 400);
        }

        // Validate max file size limit (in Megabytes)
        $maxSizeBytes = $s3Config->max_size * 1024 * 1024;
        if ($file->getSize() > $maxSizeBytes) {
            return response()->json([
                'error' => "File size exceeds the maximum allowed limit of {$s3Config->max_size} MB"
            ], 400);
        }

        try {
            $contents = file_get_contents($file->getRealPath());
            $extension = $file->getClientOriginalExtension();
            if (empty($extension)) {
                $extension = $file->guessExtension() ?? 'bin';
            }

            $randomString = bin2hex(random_bytes(12));
            $directory = $s3Config->directory ? trim($s3Config->directory, '/') : 'ryzumi-api';
            $key = $directory . '/' . $randomString . '.' . $extension;

            // Dynamically configure and build Flysystem S3 disk
            $diskConfig = [
                'driver' => 's3',
                'key' => $s3Config->access_key_id,
                'secret' => $s3Config->secret_access_key,
                'region' => 'auto',
                'bucket' => $s3Config->bucket,
                'endpoint' => $s3Config->endpoint,
                'use_path_style_endpoint' => true,
            ];

            $disk = \Illuminate\Support\Facades\Storage::build($diskConfig);
            $disk->put($key, $contents, [
                'visibility' => 'public',
                'ContentType' => $file->getClientMimeType(),
            ]);

            // Construct S3 URL
            $url = rtrim($s3Config->endpoint, '/') . '/' . $s3Config->bucket . '/' . $key;

            $duration = (int) round((microtime(true) - $startTime) * 1000);

            // Log API request
            $this->logApiAccess($request->method(), $any, 200, $duration, $request->ip(), $userData);

            // Update request stats
            $this->incrementStats();

            return response()->json([
                'success' => true,
                'url' => $url,
                'fileName' => $key,
                'size' => strlen($contents)
            ]);

        } catch (\Exception $e) {
            $duration = (int) round((microtime(true) - $startTime) * 1000);
            $this->logApiAccess($request->method(), $any, 500, $duration, $request->ip(), $userData, true);

            return response()->json([
                'error' => 'Failed to upload to S3 storage: ' . $e->getMessage()
            ], 500);
        }
    }
}
