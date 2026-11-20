<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiWebToolService
{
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
                    'description' => 'Search the internet for up-to-date information, news, facts, documentation, anime/character details, or anything not present in the local Ryzumi API context.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'query' => [
                                'type' => 'string',
                                'description' => 'The search query string.',
                            ],
                            'maxResults' => [
                                'type' => 'integer',
                                'description' => 'Maximum number of search results to return (1-10, default 5).',
                                'minimum' => 1,
                                'maximum' => 10,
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
                    'description' => 'Fetch and extract readable text/markdown content from a public HTTP/HTTPS web page URL.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'url' => [
                                'type' => 'string',
                                'description' => 'The public http:// or https:// URL to fetch.',
                            ],
                            'maxChars' => [
                                'type' => 'integer',
                                'description' => 'Maximum characters to extract (500-15000, default 8000).',
                                'minimum' => 500,
                                'maximum' => 15000,
                            ],
                        ],
                        'required' => ['url'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Execute a named tool call and return a JSON-encoded result string.
     *
     * @param array<string, mixed> $arguments
     */
    public function execute(string $toolName, array $arguments): string
    {
        return match ($toolName) {
            'web_search' => $this->search(
                query: trim((string) ($arguments['query'] ?? '')),
                maxResults: (int) ($arguments['maxResults'] ?? 5),
            ),
            'web_fetch' => $this->fetch(
                url: trim((string) ($arguments['url'] ?? '')),
                maxChars: (int) ($arguments['maxChars'] ?? 8000),
            ),
            default => json_encode(['error' => "Unknown tool: {$toolName}"], JSON_UNESCAPED_UNICODE),
        };
    }

    /**
     * Search the web via POST {OPENAI_API_ENDPOINT}/tools/search.
     */
    public function search(string $query, int $maxResults = 5): string
    {
        if ($query === '') {
            return (string) json_encode(['error' => 'Search query cannot be empty.']);
        }

        $endpoint = rtrim((string) config('services.ai.endpoint', ''), '/');
        $apiKey = (string) config('services.ai.api_key', '');
        $maxResults = max(1, min(20, $maxResults));

        if ($endpoint === '' || $apiKey === '') {
            return (string) json_encode(['error' => 'AI gateway credentials are not configured.']);
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout(20)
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

            $body = $response->body();
            // Truncate overly large payloads to keep context window healthy
            return mb_strlen($body) > 16000 ? mb_substr($body, 0, 16000) . '...' : $body;
        } catch (Throwable $e) {
            Log::warning('AI web_search tool exception.', [
                'query' => mb_substr($query, 0, 120),
                'error' => $e->getMessage(),
            ]);

            return (string) json_encode(['error' => 'Web search request failed.']);
        }
    }

    /**
     * Fetch readable web page content via POST {OPENAI_API_ENDPOINT}/tools/fetch.
     */
    public function fetch(string $url, int $maxChars = 8000): string
    {
        if ($url === '' || !preg_match('/^https?:\/\/.+/i', $url)) {
            return (string) json_encode(['error' => 'URL must start with http:// or https://']);
        }

        $endpoint = rtrim((string) config('services.ai.endpoint', ''), '/');
        $apiKey = (string) config('services.ai.api_key', '');
        $maxChars = max(500, min(15000, $maxChars));

        if ($endpoint === '' || $apiKey === '') {
            return (string) json_encode(['error' => 'AI gateway credentials are not configured.']);
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout(25)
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

            $body = $response->body();

            return mb_strlen($body) > 18000 ? mb_substr($body, 0, 18000) . '...' : $body;
        } catch (Throwable $e) {
            Log::warning('AI web_fetch tool exception.', [
                'url' => mb_substr($url, 0, 200),
                'error' => $e->getMessage(),
            ]);

            return (string) json_encode(['error' => 'Web fetch request failed.']);
        }
    }
}
