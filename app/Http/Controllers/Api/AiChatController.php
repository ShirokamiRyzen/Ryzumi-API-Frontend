<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AiChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AiChatController extends Controller
{
    public function __construct(
        private readonly AiChatService $aiChatService
    ) {}

    /**
     * Handle authenticated server-side AI chat requests (SSE streaming + JSON fallback).
     */
    public function send(Request $request): JsonResponse|StreamedResponse
    {
        $validator = Validator::make($request->all(), [
            'message' => ['nullable', 'string', 'max:4000'],
            'image' => ['nullable', 'string', 'max:4500000', 'regex:/^data:image\/(jpeg|jpg|png|webp);base64,[A-Za-z0-9+\/=]+$/'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.role' => ['required_with:history', 'string', 'in:user,assistant'],
            'history.*.content' => ['nullable', 'string', 'max:4000'],
            'history.*.image' => ['nullable', 'string', 'max:4500000', 'regex:/^data:image\/(jpeg|jpg|png|webp);base64,[A-Za-z0-9+\/=]+$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first() ?: __('Invalid chat request payload.'),
                'data' => null,
            ], 422);
        }

        $validated = $validator->validated();
        $message = trim((string) ($validated['message'] ?? ''));
        $image = isset($validated['image']) && is_string($validated['image']) ? trim($validated['image']) : null;

        if ($message === '' && ($image === null || $image === '')) {
            return response()->json([
                'status' => false,
                'message' => __('Please enter a message or attach an image.'),
                'data' => null,
            ], 422);
        }

        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => __('Unauthenticated.'),
                'data' => null,
            ], 401);
        }

        $history = $validated['history'] ?? [];

        // Stream via Server-Sent Events when client requests event-stream
        if (str_contains(strtolower((string) $request->header('Accept', '')), 'text/event-stream')) {
            // Release PHP session lock immediately so concurrent dashboard requests are not blocked
            if ($request->hasSession()) {
                $request->session()->save();
            }

            return response()->stream(function () use ($user, $message, $image, $history): void {
                if (function_exists('set_time_limit')) {
                    @set_time_limit(0);
                }

                $sendEvent = static function (string $event, array $payload): void {
                    echo "event: {$event}\n";
                    echo 'data: ' . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    @flush();
                };

                try {
                    $result = $this->aiChatService->streamChat(
                        user: $user,
                        message: $message,
                        imageBase64: $image,
                        history: $history,
                        onDelta: static function (string $delta) use ($sendEvent): void {
                            $sendEvent('delta', ['text' => $delta]);
                        },
                        onModelSelected: static function (string $model, bool $fallbackUsed) use ($sendEvent): void {
                            $sendEvent('meta', [
                                'model' => $model,
                                'fallback_used' => $fallbackUsed,
                            ]);
                        },
                        onStatus: static function (string $statusText) use ($sendEvent): void {
                            $sendEvent('status', ['text' => $statusText]);
                        },
                    );

                    $sendEvent('done', [
                        'model' => $result['model'],
                        'fallback_used' => $result['fallback_used'],
                    ]);
                } catch (RuntimeException $e) {
                    $sendEvent('error', ['message' => __($e->getMessage())]);
                } catch (Throwable) {
                    $sendEvent('error', ['message' => __('Failed to process AI request. Please try again later.')]);
                }
            }, 200, [
                'Content-Type' => 'text/event-stream; charset=utf-8',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Connection' => 'keep-alive',
                'X-Accel-Buffering' => 'no',
            ]);
        }

        try {
            $result = $this->aiChatService->chat(
                user: $user,
                message: $message,
                imageBase64: $image,
                history: $history,
            );

            return response()->json([
                'status' => true,
                'message' => 'OK',
                'data' => [
                    'reply' => $result['reply'],
                    'model' => $result['model'],
                    'fallback_used' => $result['fallback_used'],
                ],
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => false,
                'message' => __($e->getMessage()),
                'data' => null,
            ], 503);
        } catch (Throwable) {
            return response()->json([
                'status' => false,
                'message' => __('Failed to process AI request. Please try again later.'),
                'data' => null,
            ], 500);
        }
    }
}
