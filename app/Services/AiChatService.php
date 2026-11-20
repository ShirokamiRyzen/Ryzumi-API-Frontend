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
    public function __construct(
        private readonly AiContextService $contextService
    ) {}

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
     * Send a chat completion request to the AI gateway with sequential model fallback.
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
        $messages = $this->buildMessagesPayload($systemPrompt, $history, $message, $imageBase64);
        $url = $endpoint . '/chat/completions';

        $lastError = 'No AI models were able to complete the request.';

        foreach ($models as $index => $model) {
            try {
                $response = Http::withToken($apiKey)
                    ->timeout($timeout)
                    ->acceptJson()
                    ->asJson()
                    ->post($url, [
                        'model' => $model,
                        'messages' => $messages,
                        'temperature' => 0.4,
                    ]);

                if (!$response->successful()) {
                    $lastError = 'HTTP ' . $response->status();
                    Log::warning('AI Gateway model request failed, falling back to next model.', [
                        'model' => $model,
                        'attempt' => $index + 1,
                        'status' => $response->status(),
                        'body_snippet' => mb_substr($response->body(), 0, 300),
                    ]);
                    continue;
                }

                $content = $this->extractReplyContent($response->json());
                if ($content === null || trim($content) === '') {
                    $lastError = 'Empty assistant reply';
                    Log::warning('AI Gateway returned empty content, falling back to next model.', [
                        'model' => $model,
                        'attempt' => $index + 1,
                    ]);
                    continue;
                }

                return [
                    'reply' => trim($content),
                    'model' => $model,
                    'fallback_used' => $index > 0,
                ];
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
     * Stream a chat completion response via SSE with sequential model fallback.
     *
     * @param array<int, array{role: string, content?: string|null, image?: string|null}> $history
     * @param callable(string): void $onDelta
     * @param callable(string, bool): void|null $onModelSelected
     * @return array{reply: string, model: string, fallback_used: bool}
     */
    public function streamChat(
        User $user,
        ?string $message,
        ?string $imageBase64,
        array $history,
        callable $onDelta,
        ?callable $onModelSelected = null
    ): array {
        $endpoint = rtrim((string) config('services.ai.endpoint', ''), '/');
        $apiKey = (string) config('services.ai.api_key', '');
        $timeout = max(15, (int) config('services.ai.timeout', 60));
        $models = $this->getConfiguredModels();

        if ($endpoint === '' || $apiKey === '' || empty($models)) {
            throw new RuntimeException('AI service is not properly configured on the server.');
        }

        $systemPrompt = $this->contextService->buildSystemPrompt($user, (string) $message);
        $messages = $this->buildMessagesPayload($systemPrompt, $history, $message, $imageBase64);
        $url = $endpoint . '/chat/completions';

        $lastError = 'No AI models were able to complete the request.';

        foreach ($models as $index => $model) {
            $emittedAny = false;
            $fullReply = '';

            try {
                $response = Http::withToken($apiKey)
                    ->timeout($timeout)
                    ->withHeaders(['Accept' => 'text/event-stream, application/json'])
                    ->withOptions(['stream' => true])
                    ->asJson()
                    ->post($url, [
                        'model' => $model,
                        'messages' => $messages,
                        'temperature' => 0.4,
                        'stream' => true,
                    ]);

                if (!$response->successful()) {
                    $lastError = 'HTTP ' . $response->status();
                    Log::warning('AI Gateway stream model failed, falling back to next model.', [
                        'model' => $model,
                        'attempt' => $index + 1,
                        'status' => $response->status(),
                    ]);
                    continue;
                }

                $contentType = strtolower((string) $response->header('Content-Type'));
                $body = $response->toPsrResponse()->getBody();

                // Fallback if upstream responded with standard JSON instead of SSE
                if (str_contains($contentType, 'application/json') && !str_contains($contentType, 'text/event-stream')) {
                    $decoded = json_decode($body->getContents(), true);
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
                    continue;
                }

                $buffer = '';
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

                        if ($line === '' || str_starts_with($line, ':')) {
                            continue;
                        }

                        if (!str_starts_with($line, 'data:')) {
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

                        $delta = $this->extractStreamDelta($decoded);
                        if ($delta !== null && $delta !== '') {
                            if (!$emittedAny) {
                                $emittedAny = true;
                                if ($onModelSelected !== null) {
                                    $onModelSelected($model, $index > 0);
                                }
                            }
                            $fullReply .= $delta;
                            $onDelta($delta);
                        }
                    }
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
