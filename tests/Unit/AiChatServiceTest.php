<?php

use App\Models\User;
use App\Services\AiChatService;
use App\Services\AiContextService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

uses(Tests\TestCase::class);

test('parses single-quoted OPENAI_MODELS list in strict priority order', function () {
    Config::set('services.ai.models', "['deepseek-v4-flash-vision-exp','deepseek-v4.1-flash','kimi-k2.8']");

    $service = app(AiChatService::class);

    expect($service->getConfiguredModels())->toBe([
        'deepseek-v4-flash-vision-exp',
        'deepseek-v4.1-flash',
        'kimi-k2.8',
    ]);
});

test('always uses the first model when it succeeds', function () {
    Config::set('services.ai.endpoint', 'https://router.example.test/v1');
    Config::set('services.ai.models', "['model-1','model-2','model-3']");
    Config::set('services.ai.api_key', 'sk-test-secret');

    $attemptedModels = [];

    Http::fake(function ($request) use (&$attemptedModels) {
        $attemptedModels[] = $request['model'];

        return Http::response([
            'choices' => [
                ['message' => ['content' => 'Hello from model 1']],
            ],
        ], 200);
    });

    $contextMock = Mockery::mock(AiContextService::class);
    $contextMock->shouldReceive('buildSystemPrompt')->once()->andReturn('System context');

    $service = new AiChatService($contextMock);
    $user = new User(['username' => 'tester', 'role' => 0]);

    $result = $service->chat($user, 'Halo');

    expect($attemptedModels)->toBe(['model-1'])
        ->and($result['reply'])->toBe('Hello from model 1')
        ->and($result['model'])->toBe('model-1')
        ->and($result['fallback_used'])->toBeFalse();
});

test('falls back sequentially to the next model until one succeeds', function () {
    Config::set('services.ai.endpoint', 'https://router.example.test/v1');
    Config::set('services.ai.models', "['model-1','model-2','model-3']");
    Config::set('services.ai.api_key', 'sk-test-secret');

    $attemptedModels = [];

    Http::fake(function ($request) use (&$attemptedModels) {
        $model = $request['model'];
        $attemptedModels[] = $model;

        if ($model === 'model-1') {
            return Http::response(['error' => 'Overloaded'], 503);
        }

        if ($model === 'model-2') {
            return Http::response(['choices' => [['message' => ['content' => '']]]], 200);
        }

        return Http::response([
            'choices' => [
                ['message' => ['content' => 'Recovered by model 3']],
            ],
        ], 200);
    });

    $contextMock = Mockery::mock(AiContextService::class);
    $contextMock->shouldReceive('buildSystemPrompt')->once()->andReturn('System context');

    $service = new AiChatService($contextMock);
    $user = new User(['username' => 'tester', 'role' => 0]);

    $result = $service->chat($user, 'Test fallback');

    expect($attemptedModels)->toBe(['model-1', 'model-2', 'model-3'])
        ->and($result['reply'])->toBe('Recovered by model 3')
        ->and($result['model'])->toBe('model-3')
        ->and($result['fallback_used'])->toBeTrue();
});

test('sends multimodal payload when base64 image is provided', function () {
    Config::set('services.ai.endpoint', 'https://router.example.test/v1');
    Config::set('services.ai.models', "['vision-model']");
    Config::set('services.ai.api_key', 'sk-test-secret');

    $capturedMessages = null;

    Http::fake(function ($request) use (&$capturedMessages) {
        $capturedMessages = $request['messages'];

        return Http::response([
            'choices' => [
                ['message' => ['content' => 'I see an error screenshot.']],
            ],
        ], 200);
    });

    $contextMock = Mockery::mock(AiContextService::class);
    $contextMock->shouldReceive('buildSystemPrompt')->once()->andReturn('System context');

    $service = new AiChatService($contextMock);
    $user = new User(['username' => 'tester', 'role' => 0]);
    $fakeImage = 'data:image/jpeg;base64,/9j/4AAQSkZJRg==';

    $result = $service->chat($user, 'Explain this screenshot', $fakeImage);

    $lastMessage = end($capturedMessages);
    expect($result['reply'])->toBe('I see an error screenshot.')
        ->and($lastMessage['role'])->toBe('user')
        ->and($lastMessage['content'])->toBeArray()
        ->and($lastMessage['content'][0]['type'])->toBe('text')
        ->and($lastMessage['content'][1]['type'])->toBe('image_url')
        ->and($lastMessage['content'][1]['image_url']['url'])->toBe($fakeImage);
});

test('guest cannot access server-side ai chat endpoint', function () {
    $response = $this->postJson(route('dashboard.ai-chat.send'), [
        'message' => 'Hello',
    ]);

    $response->assertRedirect(route('login'));
});

test('i18n translation files remain valid JSON with AI chat keys', function () {
    $en = json_decode(file_get_contents(base_path('lang/en.json')), true, 512, JSON_THROW_ON_ERROR);
    $id = json_decode(file_get_contents(base_path('lang/id.json')), true, 512, JSON_THROW_ON_ERROR);

    expect($en)->toHaveKey('Ryzumi AI Assistant')
        ->and($id)->toHaveKey('Ryzumi AI Assistant')
        ->and($en)->toHaveKey('Auto-compressed to 70% JPEG')
        ->and($id)->toHaveKey('Auto-compressed to 70% JPEG')
        ->and($en)->toHaveKey('Powered with')
        ->and($id)->toHaveKey('Powered with');
});

test('streams SSE deltas and falls back sequentially when first model fails', function () {
    Config::set('services.ai.endpoint', 'https://router.example.test/v1');
    Config::set('services.ai.models', "['stream-1','stream-2']");
    Config::set('services.ai.api_key', 'sk-test-secret');

    $attemptedModels = [];
    $sseBody = implode("\n", [
        'data: {"choices":[{"delta":{"content":"Halo "}}]}',
        'data: {"choices":[{"delta":{"content":"Ryzumi!"}}]}',
        'data: [DONE]',
        '',
    ]);

    Http::fake(function ($request) use (&$attemptedModels, $sseBody) {
        $model = $request['model'];
        $attemptedModels[] = $model;

        if ($model === 'stream-1') {
            return Http::response(['error' => 'Unavailable'], 503);
        }

        return Http::response($sseBody, 200, ['Content-Type' => 'text/event-stream']);
    });

    $contextMock = Mockery::mock(AiContextService::class);
    $contextMock->shouldReceive('buildSystemPrompt')->once()->andReturn('System context');

    $service = new AiChatService($contextMock);
    $user = new User(['username' => 'tester', 'role' => 0]);

    $chunks = [];
    $selectedModel = null;
    $result = $service->streamChat(
        user: $user,
        message: 'Test SSE',
        imageBase64: null,
        history: [],
        onDelta: function (string $delta) use (&$chunks): void {
            $chunks[] = $delta;
        },
        onModelSelected: function (string $model) use (&$selectedModel): void {
            $selectedModel = $model;
        },
    );

    expect($attemptedModels)->toBe(['stream-1', 'stream-2'])
        ->and($selectedModel)->toBe('stream-2')
        ->and($chunks)->toBe(['Halo ', 'Ryzumi!'])
        ->and($result['reply'])->toBe('Halo Ryzumi!')
        ->and($result['fallback_used'])->toBeTrue();
});

test('executes web_search tool via router.ryzumi.net during SSE streaming', function () {
    Config::set('services.ai.endpoint', 'https://router.example.test/v1');
    Config::set('services.ai.models', "['tool-model']");
    Config::set('services.ai.api_key', 'sk-test-secret');

    $chatCallCount = 0;
    $searchCalledWith = null;

    Http::fake(function ($request) use (&$chatCallCount, &$searchCalledWith) {
        if (str_ends_with($request->url(), '/tools/search')) {
            $searchCalledWith = $request->data();

            return Http::response([
                'results' => [
                    [
                        'title' => 'Inugami Korone - Hololive',
                        'url' => 'https://hololive.hololivepro.com/en/talents/inugami-korone/',
                        'snippet' => 'Dog-eared VTuber from Hololive Gamers.',
                    ],
                ],
            ], 200);
        }

        $chatCallCount++;

        if ($chatCallCount === 1) {
            $toolStream = implode("\n", [
                'data: {"choices":[{"delta":{"tool_calls":[{"index":0,"id":"call_1","type":"function","function":{"name":"web_search","arguments":"{\"query\":\"dog ear anime"}}]}}]}',
                'data: {"choices":[{"delta":{"tool_calls":[{"index":0,"function":{"arguments":" bone clip vtuber\",\"maxResults\":3}"}}]}}]}',
                'data: [DONE]',
                '',
            ]);

            return Http::response($toolStream, 200, ['Content-Type' => 'text/event-stream']);
        }

        $finalStream = implode("\n", [
            'data: {"choices":[{"delta":{"content":"Itu Inugami Korone, Kak!"}}]}',
            'data: [DONE]',
            '',
        ]);

        return Http::response($finalStream, 200, ['Content-Type' => 'text/event-stream']);
    });

    $contextMock = Mockery::mock(AiContextService::class);
    $contextMock->shouldReceive('buildSystemPrompt')->once()->andReturn('System context');

    $service = new AiChatService($contextMock);
    $user = new User(['username' => 'ryzumi', 'role' => 0]);

    $statuses = [];
    $result = $service->streamChat(
        user: $user,
        message: 'Siapa karakter ini?',
        imageBase64: null,
        history: [],
        onDelta: static function (string $delta): void {},
        onStatus: function (string $status) use (&$statuses): void {
            $statuses[] = $status;
        },
    );

    expect($chatCallCount)->toBe(2)
        ->and($searchCalledWith)->toBe([
            'query' => 'dog ear anime bone clip vtuber',
            'maxResults' => 3,
        ])
        ->and($statuses)->not->toBeEmpty()
        ->and($result['reply'])->toBe('Itu Inugami Korone, Kak!');
});

test('system prompt includes live server time', function () {
    $service = app(AiContextService::class);
    $user = new User(['username' => 'ryzumi', 'role' => 0]);

    $prompt = $service->buildSystemPrompt($user, 'jam berapa sekarang?');

    expect($prompt)
        ->toContain('## LIVE SERVER TIME')
        ->toContain('WIB (Asia/Jakarta, UTC+7):')
        ->toContain('UTC:');
});
