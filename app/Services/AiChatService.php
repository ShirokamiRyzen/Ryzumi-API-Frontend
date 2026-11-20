<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class AiChatService
{
    private const MAX_TOOL_ROUNDS = 3;

    private readonly AiWebToolService $webToolService;

    public function __construct(
        private readonly AiContextService $contextService,
        ?AiWebToolService $webToolService = null
    ) {
        $this->webToolService = $webToolService ?? app(AiWebToolService::class);
    }

    /**
     * Parse configured AI models in strict priority order.
     *
     * @return array<int, string>
     */
    public function getConfiguredModels(): array
    {
        $raw = config('services.ai.models');

        if (is_array($raw)) {
            return array_values(array_filter(array_map('trim', $raw)));
        }

        $value = trim((string) $raw);
        if ($value === '') {
            return [];
        }

        // Try standard JSON array first
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map(
                static fn ($item): string => trim((string) $item),
                $decoded
            )));
        }

        // Support single-quoted array syntax like "['model-a','model-b','model-c']"
        if (str_starts_with($value, '[') && str_ends_with($value, ']')) {
            $normalized = str_replace("'", '"', $value);
            $decodedNormalized = json_decode($normalized, true);
            if (is_array($decodedNormalized)) {
                return array_values(array_filter(array_map(
                    static fn ($item): string => trim((string) $item),
                    $decodedNormalized
                )));
            }
        }

        // Fallback to comma-separated list
        $cleaned = trim($value, "[] \t\n\r\0\x0B");
        $parts = explode(',', $cleaned);

        return array_values(array_filter(array_map(
            static fn (string $part): string => trim($part, " \t\n\r\0\x0B\"'"),
            $parts
        )));
    }

    /**
     * Send a non-streaming chat completion request with tool calling and sequential model fallback.
     *
     * @param array<int, array{role: string, content?: string|null, image?: string|null}> $history
     * @return array{reply: string, model: string, fallback_used: bool}
     */
    public function chat(User $user, ?string $message, ?string $imageBase64 = null, array $history = []): array
    {
        $endpoint = rtrim((string) config('services.ai.endpoint', ''), '/');
        $apiKey = (string) config('services.ai.api_key', '');
        $timeout = max(10, (int) config('services.ai.timeout', 60));
        $models = $this->getConfiguredModels();

        if ($endpoint === '' || $apiKey === '' || empty($models)) {
            throw new RuntimeException('AI service is not properly configured on the server.');
        }

        $systemPrompt = $this->contextService->buildSystemPrompt($user, (string) $message);
        $baseMessages = $this->buildMessagesPayload($systemPrompt, $history, $message, $imageBase64);
        $tools = $this->webToolService->getToolDefinitions();
        $url = $endpoint . '/chat/completions';

        $lastError = 'No AI models were able to complete the request.';

        foreach ($models as $index => $model) {
            try {
                $workingMessages = $baseMessages;
                $useTools = true;

                for ($round = 0; $round <= self::MAX_TOOL_ROUNDS; $round++) {
                    $payload = [
                        'model' => $model,
                        'messages' => $workingMessages,
                        'temperature' => 0.4,
                    ];

                    if ($useTools && $round < self::MAX_TOOL_ROUNDS) {
                        $payload['tools'] = $tools;
                        $payload['tool_choice'] = 'auto';
                    }

                    $response = Http::withToken($apiKey)
                        ->timeout($timeout)
                        ->acceptJson()
                        ->asJson()
                        ->post($url, $payload);

                    // If model rejects tool definitions with 400 on first round, retry once without tools
                    if ($response->status() === 400 && $useTools && $round === 0) {
                        $useTools = false;
                        $round--;
                        continue;
                    }

                    if (!$response->successful()) {
                        $lastError = 'HTTP ' . $response->status();
                        Log::warning('AI Gateway model request failed, falling back to next model.', [
                            'model' => $model,
                            'attempt' => $index + 1,
                            'status' => $response->status(),
                            'body_snippet' => mb_substr($response->body(), 0, 300),
                        ]);
                        break;
                    }

                    $json = $response->json();
                    $toolCalls = $this->extractJsonToolCalls($json);

                    if (!empty($toolCalls) && $round < self::MAX_TOOL_ROUNDS) {
                        $workingMessages[] = [
                            'role' => 'assistant',
                            'content' => $this->extractReplyContent($json) ?? '',
                            'tool_calls' => $toolCalls,
                        ];

                        foreach ($toolCalls as $tc) {
                            $fnName = (string) ($tc['function']['name'] ?? '');
                            $rawArgs = (string) ($tc['function']['arguments'] ?? '{}');
                            $args = json_decode($rawArgs, true);
                            $toolOutput = $this->webToolService->execute($fnName, is_array($args) ? $args : []);

                            $workingMessages[] = [
                                'role' => 'tool',
                                'tool_call_id' => (string) ($tc['id'] ?? ('call_' . uniqid())),
                                'name' => $fnName,
                                'content' => $toolOutput,
                            ];
                        }

                        continue;
                    }

                    $content = $this->extractReplyContent($json);
                    if ($content === null || trim($content) === '') {
                        $lastError = 'Empty assistant reply';
                        Log::warning('AI Gateway returned empty content, falling back to next model.', [
                            'model' => $model,
                            'attempt' => $index + 1,
                        ]);
                        break;
                    }

                    return [
                        'reply' => trim($content),
                        'model' => $model,
                        'fallback_used' => $index > 0,
                    ];
                }
            } catch (ConnectionException $e) {
                $lastError = 'Connection timeout/error';
                Log::warning('AI Gateway connection exception, falling back to next model.', [
                    'model' => $model,
                    'attempt' => $index + 1,
                    'error' => $e->getMessage(),
                ]);
            } catch (Throwable $e) {
                $lastError = 'Unexpected error';
                Log::warning('AI Gateway unexpected exception, falling back to next model.', [
                    'model' => $model,
                    'attempt' => $index + 1,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::error('All configured AI Gateway models failed.', [
            'models_tried' => $models,
            'last_error' => $lastError,
        ]);

        throw new RuntimeException('All AI models are currently unavailable. Please try again shortly.');
    }

    /**
     * Stream a chat completion response via SSE with OpenAI tool calling (web_search / web_fetch)
     * and sequential model fallback.
     *
     * @param array<int, array{role: string, content?: string|null, image?: string|null}> $history
     * @param callable(string): void $onDelta
     * @param callable(string, bool): void|null $onModelSelected
     * @param callable(string): void|null $onStatus
     * @return array{reply: string, model: string, fallback_used: bool}
     */
    public function streamChat(
        User $user,
        ?string $message,
        ?string $imageBase64,
        array $history,
        callable $onDelta,
        ?callable $onModelSelected = null,
        ?callable $onStatus = null
    ): array {
        $endpoint = rtrim((string) config('services.ai.endpoint', ''), '/');
        $apiKey = (string) config('services.ai.api_key', '');
        $timeout = max(15, (int) config('services.ai.timeout', 60));
        $models = $this->getConfiguredModels();

        if ($endpoint === '' || $apiKey === '' || empty($models)) {
            throw new RuntimeException('AI service is not properly configured on the server.');
        }

        $systemPrompt = $this->contextService->buildSystemPrompt($user, (string) $message);
        $baseMessages = $this->buildMessagesPayload($systemPrompt, $history, $message, $imageBase64);
        $tools = $this->webToolService->getToolDefinitions();
        $url = $endpoint . '/chat/completions';

        $lastError = 'No AI models were able to complete the request.';

        foreach ($models as $index => $model) {
            $emittedAny = false;
            $fullReply = '';
            $workingMessages = $baseMessages;
            $useTools = true;

            try {
                for ($round = 0; $round <= self::MAX_TOOL_ROUNDS; $round++) {
                    $payload = [
                        'model' => $model,
                        'messages' => $workingMessages,
                        'temperature' => 0.4,
                        'stream' => true,
                    ];

                    if ($useTools && $round < self::MAX_TOOL_ROUNDS) {
                        $payload['tools'] = $tools;
                        $payload['tool_choice'] = 'auto';
                    }

                    $response = Http::withToken($apiKey)
                        ->timeout($timeout)
                        ->withHeaders(['Accept' => 'text/event-stream, application/json'])
                        ->withOptions(['stream' => true])
                        ->asJson()
                        ->post($url, $payload);

                    // Retry once without tools if model rejects tool definitions with 400
                    if ($response->status() === 400 && $useTools && $round === 0 && !$emittedAny) {
                        $useTools = false;
                        $round--;
                        continue;
                    }

                    if (!$response->successful()) {
                        $lastError = 'HTTP ' . $response->status();
                        Log::warning('AI Gateway stream model failed, falling back to next model.', [
                            'model' => $model,
                            'attempt' => $index + 1,
                            'status' => $response->status(),
                        ]);
                        break;
                    }

                    $contentType = strtolower((string) $response->header('Content-Type'));
                    $body = $response->toPsrResponse()->getBody();

                    // Handle non-streamed JSON fallback from upstream
                    if (str_contains($contentType, 'application/json') && !str_contains($contentType, 'text/event-stream')) {
                        $decoded = json_decode($body->getContents(), true);
                        $toolCalls = $this->extractJsonToolCalls($decoded);

                        if (!empty($toolCalls) && $round < self::MAX_TOOL_ROUNDS) {
                            $this->appendExecutedToolCalls($workingMessages, $toolCalls, $this->extractReplyContent($decoded) ?? '', $onStatus);
                            continue;
                        }

                        $content = $this->extractReplyContent($decoded);
                        if ($content !== null && trim($content) !== '') {
                            if ($onModelSelected !== null) {
                                $onModelSelected($model, $index > 0);
                            }
                            $onDelta($content);

                            return [
                                'reply' => trim($content),
                                'model' => $model,
                                'fallback_used' => $index > 0,
                            ];
                        }

                        $lastError = 'Empty JSON reply';
                        break;
                    }

                    $buffer = '';
                    $roundContent = '';
                    $streamedToolCalls = [];

                    while (!$body->eof()) {
                        $chunk = $body->read(1024);
                        if ($chunk === '') {
                            usleep(10000);
                            continue;
                        }

                        $buffer .= $chunk;

                        while (($newlinePos = strpos($buffer, "\n")) !== false) {
                            $line = trim(substr($buffer, 0, $newlinePos));
                            $buffer = substr($buffer, $newlinePos + 1);

                            if ($line === '' || str_starts_with($line, ':') || !str_starts_with($line, 'data:')) {
                                continue;
                            }

                            $data = trim(substr($line, 5));
                            if ($data === '[DONE]') {
                                break 2;
                            }

                            $decoded = json_decode($data, true);
                            if (!is_array($decoded)) {
                                continue;
                            }

                            // Accumulate tool_calls deltas if model requests web_search / web_fetch
                            $deltaToolCalls = $decoded['choices'][0]['delta']['tool_calls'] ?? null;
                            if (is_array($deltaToolCalls)) {
                                $this->mergeStreamedToolCallDeltas($streamedToolCalls, $deltaToolCalls);
                            }

                            // Emit text content deltas immediately
                            $delta = $this->extractStreamDelta($decoded);
                            if ($delta !== null && $delta !== '') {
                                if (!$emittedAny) {
                                    $emittedAny = true;
                                    if ($onModelSelected !== null) {
                                        $onModelSelected($model, $index > 0);
                                    }
                                }
                                $roundContent .= $delta;
                                $fullReply .= $delta;
                                $onDelta($delta);
                            }
                        }
                    }

                    if (!empty($streamedToolCalls) && $round < self::MAX_TOOL_ROUNDS) {
                        $normalizedCalls = $this->finalizeStreamedToolCalls($streamedToolCalls);
                        $this->appendExecutedToolCalls($workingMessages, $normalizedCalls, $roundContent, $onStatus);
                        continue;
                    }

                    if ($emittedAny && trim($fullReply) !== '') {
                        return [
                            'reply' => trim($fullReply),
                            'model' => $model,
                            'fallback_used' => $index > 0,
                        ];
                    }

                    $lastError = 'Empty stream reply';
                    Log::warning('AI Gateway stream returned empty content, falling back to next model.', [
                        'model' => $model,
                        'attempt' => $index + 1,
                    ]);
                    break;
                }
            } catch (ConnectionException $e) {
                $lastError = 'Connection timeout/error';
                Log::warning('AI Gateway stream connection exception, falling back to next model.', [
                    'model' => $model,
                    'attempt' => $index + 1,
                    'error' => $e->getMessage(),
                ]);
                if ($emittedAny) {
                    return [
                        'reply' => trim($fullReply),
                        'model' => $model,
                        'fallback_used' => $index > 0,
                    ];
                }
            } catch (Throwable $e) {
                $lastError = 'Unexpected stream error';
                Log::warning('AI Gateway stream unexpected exception, falling back to next model.', [
                    'model' => $model,
                    'attempt' => $index + 1,
                    'error' => $e->getMessage(),
                ]);
                if ($emittedAny) {
                    return [
                        'reply' => trim($fullReply),
                        'model' => $model,
                        'fallback_used' => $index > 0,
                    ];
                }
            }
        }

        Log::error('All configured AI Gateway models failed during streaming.', [
            'models_tried' => $models,
            'last_error' => $lastError,
        ]);

        throw new RuntimeException('All AI models are currently unavailable. Please try again shortly.');
    }

    /**
     * Execute requested tool calls and append assistant + tool messages to conversation state.
     *
     * @param array<int, array<string, mixed>> $workingMessages
     * @param array<int, array<string, mixed>> $toolCalls
     * @param callable(string): void|null $onStatus
     */
    private function appendExecutedToolCalls(
        array &$workingMessages,
        array $toolCalls,
        string $assistantContent,
        ?callable $onStatus
    ): void {
        $workingMessages[] = [
            'role' => 'assistant',
            'content' => $assistantContent !== '' ? $assistantContent : null,
            'tool_calls' => $toolCalls,
        ];

        foreach ($toolCalls as $tc) {
            $fnName = (string) ($tc['function']['name'] ?? '');
            $rawArgs = (string) ($tc['function']['arguments'] ?? '{}');
            $args = json_decode($rawArgs, true);
            $argsArray = is_array($args) ? $args : [];

            if ($onStatus !== null) {
                if ($fnName === 'web_search') {
                    $q = mb_substr(trim((string) ($argsArray['query'] ?? '')), 0, 60);
                    $onStatus($q !== '' ? __('Searching the web') . ": {$q}..." : __('Searching the web...'));
                } elseif ($fnName === 'web_fetch') {
                    $host = parse_url((string) ($argsArray['url'] ?? ''), PHP_URL_HOST) ?: '';
                    $onStatus($host !== '' ? __('Reading webpage') . ": {$host}..." : __('Reading webpage...'));
                }
            }

            $toolOutput = $this->webToolService->execute($fnName, $argsArray);

            $workingMessages[] = [
                'role' => 'tool',
                'tool_call_id' => (string) ($tc['id'] ?? ('call_' . uniqid())),
                'name' => $fnName,
                'content' => $toolOutput,
            ];
        }
    }

    /**
     * Merge incremental streamed OpenAI tool_call deltas by index.
     *
     * @param array<int, array<string, mixed>> $accumulator
     * @param array<int, array<string, mixed>> $deltas
     */
    private function mergeStreamedToolCallDeltas(array &$accumulator, array $deltas): void
    {
        foreach ($deltas as $delta) {
            if (!is_array($delta)) {
                continue;
            }
            $idx = (int) ($delta['index'] ?? 0);
            if (!isset($accumulator[$idx])) {
                $accumulator[$idx] = [
                    'id' => '',
                    'type' => 'function',
                    'function' => [
                        'name' => '',
                        'arguments' => '',
                    ],
                ];
            }

            if (!empty($delta['id']) && is_string($delta['id'])) {
                $accumulator[$idx]['id'] = $delta['id'];
            }
            if (!empty($delta['type']) && is_string($delta['type'])) {
                $accumulator[$idx]['type'] = $delta['type'];
            }
            if (isset($delta['function']['name']) && is_string($delta['function']['name'])) {
                $accumulator[$idx]['function']['name'] .= $delta['function']['name'];
            }
            if (isset($delta['function']['arguments']) && is_string($delta['function']['arguments'])) {
                $accumulator[$idx]['function']['arguments'] .= $delta['function']['arguments'];
            }
        }
    }

    /**
     * Normalize accumulated streamed tool calls into standard OpenAI tool_calls format.
     *
     * @param array<int, array<string, mixed>> $accumulator
     * @return array<int, array<string, mixed>>
     */
    private function finalizeStreamedToolCalls(array $accumulator): array
    {
        ksort($accumulator);
        $calls = [];
        foreach ($accumulator as $idx => $call) {
            $name = trim((string) ($call['function']['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $calls[] = [
                'id' => $call['id'] !== '' ? $call['id'] : ('call_' . $idx . '_' . uniqid()),
                'type' => 'function',
                'function' => [
                    'name' => $name,
                    'arguments' => $call['function']['arguments'] !== '' ? $call['function']['arguments'] : '{}',
                ],
            ];
        }

        return $calls;
    }

    /**
     * Extract tool_calls from a non-streaming JSON chat completion response.
     *
     * @param mixed $payload
     * @return array<int, array<string, mixed>>
     */
    private function extractJsonToolCalls(mixed $payload): array
    {
        if (!is_array($payload)) {
            return [];
        }

        $toolCalls = $payload['choices'][0]['message']['tool_calls'] ?? null;

        return is_array($toolCalls) ? $toolCalls : [];
    }

    /**
     * Build OpenAI-compatible messages array including multimodal image support.
     *
     * @param array<int, array{role: string, content?: string|null, image?: string|null}> $history
     * @return array<int, array<string, mixed>>
     */
    private function buildMessagesPayload(
        string $systemPrompt,
        array $history,
        ?string $message,
        ?string $imageBase64
    ): array {
        $messages = [
            [
                'role' => 'system',
                'content' => $systemPrompt,
            ],
        ];

        // Keep the latest 16 history turns to control token size and latency
        $recentHistory = array_slice($history, -16);
        foreach ($recentHistory as $turn) {
            $role = ($turn['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $text = trim((string) ($turn['content'] ?? ''));
            $turnImage = isset($turn['image']) && is_string($turn['image']) ? trim($turn['image']) : null;

            if ($role === 'user' && $turnImage !== null && $turnImage !== '') {
                $messages[] = [
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $text !== '' ? $text : 'Analyze this image.'],
                        ['type' => 'image_url', 'image_url' => ['url' => $turnImage]],
                    ],
                ];
            } elseif ($text !== '') {
                $messages[] = [
                    'role' => $role,
                    'content' => $text,
                ];
            }
        }

        $currentText = trim((string) $message);
        $currentImage = is_string($imageBase64) ? trim($imageBase64) : '';

        if ($currentImage !== '') {
            $messages[] = [
                'role' => 'user',
                'content' => [
                    ['type' => 'text', 'text' => $currentText !== '' ? $currentText : 'Please analyze this image.'],
                    ['type' => 'image_url', 'image_url' => ['url' => $currentImage]],
                ],
            ];
        } else {
            $messages[] = [
                'role' => 'user',
                'content' => $currentText,
            ];
        }

        return $messages;
    }

    /**
     * Extract text reply from OpenAI-compatible chat completion response.
     *
     * @param mixed $payload
     */
    private function extractReplyContent(mixed $payload): ?string
    {
        if (!is_array($payload)) {
            return null;
        }

        $content = $payload['choices'][0]['message']['content'] ?? null;

        if (is_string($content)) {
            return $content;
        }

        if (is_array($content)) {
            $texts = [];
            foreach ($content as $part) {
                if (is_array($part) && ($part['type'] ?? '') === 'text' && is_string($part['text'] ?? null)) {
                    $texts[] = $part['text'];
                }
            }

            return !empty($texts) ? implode("\n", $texts) : null;
        }

        return null;
    }

    /**
     * Extract incremental text delta from an OpenAI-compatible SSE chunk.
     *
     * @param array<string, mixed> $payload
     */
    private function extractStreamDelta(array $payload): ?string
    {
        $delta = $payload['choices'][0]['delta']['content'] ?? null;

        if (is_string($delta)) {
            return $delta;
        }

        if (is_array($delta)) {
            $texts = [];
            foreach ($delta as $part) {
                if (is_array($part) && ($part['type'] ?? '') === 'text' && is_string($part['text'] ?? null)) {
                    $texts[] = $part['text'];
                }
            }

            return !empty($texts) ? implode('', $texts) : null;
        }

        return null;
    }
}
