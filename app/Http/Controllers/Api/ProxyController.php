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

        // 3. Prepare HTTP headers
        $headers = [
            'Authorization' => 'Bearer ' . $node->api_key,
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
                    'query' => $queryParams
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

            // 4. Update request stats on success
            if ($response->successful()) {
                try {
                    $stats = Statistic::first();
                    if ($stats) {
                        $stats->increment('total_requests');
                        $stats->increment('daily_requests');
                    }
                } catch (\Exception $e) {
                    Log::error('Proxy stats increment failed: ' . $e->getMessage());
                }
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
            return response()->json([
                'success' => false,
                'message' => 'Failed to connect to the backend server.',
                'error' => $e->getMessage()
            ], 502);
        }
    }
}
