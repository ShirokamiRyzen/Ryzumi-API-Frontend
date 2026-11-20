<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiWebToolService
{
    private const SEARCH_TIMEOUT_SECONDS = 8;
    private const FETCH_TIMEOUT_SECONDS = 10;
    private const CONNECT_TIMEOUT_SECONDS = 4;
    private const CACHE_TTL_SECONDS = 300;

    /**
     * OpenAI-compatible tool definitions for web search and URL fetching.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getToolDefinitions(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'web_search',
                    'description' => 'Search the internet for up-to-date facts, news, documentation, or anime/character info. Usually 1 concise query is enough; answer directly from snippets without calling web_fetch unless full page text is strictly needed.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'query' => [
                                'type' => 'string',
                                'description' => 'Concise search query string.',
                            ],
                            'maxResults' => [
                                'type' => 'integer',
                                'description' => 'Maximum results (1-6, default 4).',
                                'minimum' => 1,
                                'maximum' => 6,
                            ],
                        ],
                        'required' => ['query'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'web_fetch',
                    'description' => 'Fetch readable text from a public HTTP/HTTPS URL only when the user gives a URL or search snippets are insufficient.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'url' => [
                                'type' => 'string',
                                'description' => 'The public http:// or https:// URL to fetch.',
                            ],
                            'maxChars' => [
                                'type' => 'integer',
                                'description' => 'Maximum characters to extract (500-4000, default 3000).',
                                'minimum' => 500,
                                'maximum' => 4000,
                            ],
                        ],
                        'required' => ['url'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Execute multiple tool calls concurrently using Http::pool() with short-term caching.
     *
     * @param array<int, array{name: string, arguments: array<string, mixed>}> $calls
     * @return array<int, string>
     */
    public function executeBatch(array $calls): array
    {
        if (count($calls) <= 1) {
            $results = [];
            foreach ($calls as $idx => $call) {
                $results[$idx] = $this->execute($call['name'], $call['arguments']);
            }

            return $results;
        }

        $endpoint = rtrim((string) config('services.ai.endpoint', ''), '/');
        $apiKey = (string) config('services.ai.api_key', '');

        $results = [];
        $pending = [];

        foreach ($calls as $idx => $call) {
            $name = $call['name'];
            $args = $call['arguments'];

            if ($name === 'web_search') {
                $query = trim((string) ($args['query'] ?? ''));
                $maxResults = max(1, min(6, (int) ($args['maxResults'] ?? 4)));
                if ($query === '') {
                    $results[$idx] = (string) json_encode(['error' => 'Search query cannot be empty.']);
                    continue;
                }
                $cacheKey = 'ai_tool_search_' . md5(strtolower($query) . '|' . $maxResults);
                $cached = Cache::get($cacheKey);
                if (is_string($cached)) {
                    $results[$idx] = $cached;
                    continue;
                }
                $pending[$idx] = [
                    'type' => 'search',
                    'cacheKey' => $cacheKey,
                    'url' => $endpoint . '/tools/search',
                    'payload' => ['query' => $query, 'maxResults' => $maxResults],
                    'timeout' => self::SEARCH_TIMEOUT_SECONDS,
                ];
            } elseif ($name === 'web_fetch') {
                $url = trim((string) ($args['url'] ?? ''));
                $maxChars = max(500, min(4000, (int) ($args['maxChars'] ?? 3000)));
                if ($url === '' || !preg_match('/^https?:\/\/.+/i', $url)) {
                    $results[$idx] = (string) json_encode(['error' => 'URL must start with http:// or https://']);
                    continue;
                }
                $cacheKey = 'ai_tool_fetch_' . md5($url . '|' . $maxChars);
                $cached = Cache::get($cacheKey);
                if (is_string($cached)) {
                    $results[$idx] = $cached;
                    continue;
                }
                $pending[$idx] = [
                    'type' => 'fetch',
                    'cacheKey' => $cacheKey,
                    'url' => $endpoint . '/tools/fetch',
                    'payload' => ['url' => $url, 'maxChars' => $maxChars],
                    'timeout' => self::FETCH_TIMEOUT_SECONDS,
                ];
            } else {
                $results[$idx] = (string) json_encode(['error' => "Unknown tool: {$name}"]);
            }
        }

        if (empty($pending)) {
            ksort($results);

            return $results;
        }

        if ($endpoint === '' || $apiKey === '') {
            foreach (array_keys($pending) as $idx) {
                $results[$idx] = (string) json_encode(['error' => 'AI gateway credentials are not configured.']);
            }
            ksort($results);

            return $results;
        }

        try {
            $responses = Http::pool(function (Pool $pool) use ($pending, $apiKey): void {
                foreach ($pending as $idx => $req) {
                    $pool->as((string) $idx)
                        ->withToken($apiKey)
                        ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                        ->timeout($req['timeout'])
                        ->acceptJson()
                        ->asJson()
                        ->post($req['url'], $req['payload']);
                }
            });

            foreach ($pending as $idx => $req) {
                $resp = $responses[(string) $idx] ?? null;
                if ($resp instanceof Response && $resp->successful()) {
                    $compact = $req['type'] === 'search'
                        ? $this->compactSearchResponse($resp->json(), $resp->body())
                        : $this->compactFetchResponse($resp->json(), $resp->body());
                    Cache::put($req['cacheKey'], $compact, self::CACHE_TTL_SECONDS);
                    $results[$idx] = $compact;
                } else {
                    $status = $resp instanceof Response ? $resp->status() : 'timeout';
                    $results[$idx] = (string) json_encode(['error' => "Tool {$req['type']} failed ({$status})."]);
                }
            }
        } catch (Throwable $e) {
            Log::warning('AI parallel tool batch failed.', ['error' => $e->getMessage()]);
            foreach (array_keys($pending) as $idx) {
                $results[$idx] ??= (string) json_encode(['error' => 'Tool request failed.']);
            }
        }

        ksort($results);

        return $results;
    }

    /**
     * Execute a single named tool call and return a compact JSON-encoded result string.
     *
     * @param array<string, mixed> $arguments
     */
    public function execute(string $toolName, array $arguments): string
    {
        return match ($toolName) {
            'web_search' => $this->search(
                query: trim((string) ($arguments['query'] ?? '')),
                maxResults: (int) ($arguments['maxResults'] ?? 4),
            ),
            'web_fetch' => $this->fetch(
                url: trim((string) ($arguments['url'] ?? '')),
                maxChars: (int) ($arguments['maxChars'] ?? 3000),
            ),
            default => (string) json_encode(['error' => "Unknown tool: {$toolName}"], JSON_UNESCAPED_UNICODE),
        };
    }

    /**
     * Search the web via POST {OPENAI_API_ENDPOINT}/tools/search.
     */
    public function search(string $query, int $maxResults = 4): string
    {
        if ($query === '') {
            return (string) json_encode(['error' => 'Search query cannot be empty.']);
        }

        $endpoint = rtrim((string) config('services.ai.endpoint', ''), '/');
        $apiKey = (string) config('services.ai.api_key', '');
        $maxResults = max(1, min(6, $maxResults));

        if ($endpoint === '' || $apiKey === '') {
            return (string) json_encode(['error' => 'AI gateway credentials are not configured.']);
        }

        $cacheKey = 'ai_tool_search_' . md5(strtolower($query) . '|' . $maxResults);
        $cached = Cache::get($cacheKey);
        if (is_string($cached)) {
            return $cached;
        }

        try {
            $response = Http::withToken($apiKey)
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout(self::SEARCH_TIMEOUT_SECONDS)
                ->acceptJson()
                ->asJson()
                ->post($endpoint . '/tools/search', [
                    'query' => $query,
                    'maxResults' => $maxResults,
                ]);

            if (!$response->successful()) {
                Log::warning('AI web_search tool failed.', [
                    'status' => $response->status(),
                    'query' => mb_substr($query, 0, 120),
                ]);

                return (string) json_encode([
                    'error' => 'Web search failed with HTTP ' . $response->status(),
                ]);
            }

            $compact = $this->compactSearchResponse($response->json(), $response->body());
            Cache::put($cacheKey, $compact, self::CACHE_TTL_SECONDS);

            return $compact;
        } catch (Throwable $e) {
            Log::warning('AI web_search tool exception.', [
                'query' => mb_substr($query, 0, 120),
                'error' => $e->getMessage(),
            ]);

            return (string) json_encode(['error' => 'Web search request timed out or failed.']);
        }
    }

    /**
     * Fetch readable web page content via POST {OPENAI_API_ENDPOINT}/tools/fetch.
     */
    public function fetch(string $url, int $maxChars = 3000): string
    {
        if ($url === '' || !preg_match('/^https?:\/\/.+/i', $url)) {
            return (string) json_encode(['error' => 'URL must start with http:// or https://']);
        }

        $endpoint = rtrim((string) config('services.ai.endpoint', ''), '/');
        $apiKey = (string) config('services.ai.api_key', '');
        $maxChars = max(500, min(4000, $maxChars));

        if ($endpoint === '' || $apiKey === '') {
            return (string) json_encode(['error' => 'AI gateway credentials are not configured.']);
        }

        $cacheKey = 'ai_tool_fetch_' . md5($url . '|' . $maxChars);
        $cached = Cache::get($cacheKey);
        if (is_string($cached)) {
            return $cached;
        }

        try {
            $response = Http::withToken($apiKey)
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout(self::FETCH_TIMEOUT_SECONDS)
                ->acceptJson()
                ->asJson()
                ->post($endpoint . '/tools/fetch', [
                    'url' => $url,
                    'maxChars' => $maxChars,
                ]);

            if (!$response->successful()) {
                Log::warning('AI web_fetch tool failed.', [
                    'status' => $response->status(),
                    'url' => mb_substr($url, 0, 200),
                ]);

                return (string) json_encode([
                    'error' => 'Web fetch failed with HTTP ' . $response->status(),
                ]);
            }

            $compact = $this->compactFetchResponse($response->json(), $response->body());
            Cache::put($cacheKey, $compact, self::CACHE_TTL_SECONDS);

            return $compact;
        } catch (Throwable $e) {
            Log::warning('AI web_fetch tool exception.', [
                'url' => mb_substr($url, 0, 200),
                'error' => $e->getMessage(),
            ]);

            return (string) json_encode(['error' => 'Web fetch request timed out or failed.']);
        }
    }

    /**
     * Strip noise from search responses so the LLM receives only compact title/url/snippet items.
     *
     * @param mixed $decoded
     */
    private function compactSearchResponse(mixed $decoded, string $rawBody): string
    {
        $items = null;
        if (is_array($decoded)) {
            if (isset($decoded['results']) && is_array($decoded['results'])) {
                $items = $decoded['results'];
            } elseif (isset($decoded['data']) && is_array($decoded['data'])) {
                $items = $decoded['data'];
            } elseif (array_is_list($decoded)) {
                $items = $decoded;
            }
        }

        if (is_array($items)) {
            $compactItems = [];
            foreach (array_slice($items, 0, 6) as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $compactItems[] = [
                    'title' => mb_substr(trim((string) ($item['title'] ?? '')), 0, 120),
                    'url' => trim((string) ($item['url'] ?? $item['link'] ?? '')),
                    'snippet' => mb_substr(
                        preg_replace('/\s+/', ' ', trim((string) ($item['snippet'] ?? $item['description'] ?? $item['content'] ?? ''))) ?? '',
                        0,
                        240
                    ),
                ];
            }

            return (string) json_encode(['results' => $compactItems], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return mb_strlen($rawBody) > 2200 ? mb_substr($rawBody, 0, 2200) . '...' : $rawBody;
    }

    /**
     * Strip excessive whitespace & metadata from fetched webpage content to speed up LLM processing.
     *
     * @param mixed $decoded
     */
    private function compactFetchResponse(mixed $decoded, string $rawBody): string
    {
        if (is_array($decoded)) {
            $title = trim((string) ($decoded['title'] ?? ''));
            $url = trim((string) ($decoded['url'] ?? ''));
            $content = (string) ($decoded['content'] ?? $decoded['text'] ?? $decoded['markdown'] ?? $decoded['data'] ?? '');
            if ($content !== '') {
                $cleaned = trim((string) preg_replace("/[ \t]+/", ' ', $content));
                $cleaned = trim((string) preg_replace("/\n{3,}/", "\n\n", $cleaned));
                $cleaned = mb_strlen($cleaned) > 3200 ? mb_substr($cleaned, 0, 3200) . '...' : $cleaned;

                return (string) json_encode(array_filter([
                    'title' => $title !== '' ? mb_substr($title, 0, 140) : null,
                    'url' => $url !== '' ? $url : null,
                    'content' => $cleaned,
                ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }

        $cleanedRaw = trim((string) preg_replace('/\s+/', ' ', $rawBody));

        return mb_strlen($cleanedRaw) > 3200 ? mb_substr($cleanedRaw, 0, 3200) . '...' : $cleanedRaw;
    }
}
