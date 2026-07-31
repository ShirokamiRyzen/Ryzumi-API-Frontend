<?php

namespace Tests\Unit;

use App\Http\Middleware\AntiDebuggerMiddleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

class AntiDebuggerMiddlewareTest extends TestCase
{
    public function test_anti_debugger_is_disabled_when_not_in_production(): void
    {
        config(['app.env' => 'local']);

        $middleware = new AntiDebuggerMiddleware();
        $request = Request::create('/', 'GET');

        $response = $middleware->handle($request, function () {
            return new Response('<html><head></head><body>Hello</body></html>');
        });

        $this->assertStringNotContainsString('data-anti-debugger', $response->getContent());
    }

    public function test_anti_debugger_is_enabled_when_in_production_for_web_routes(): void
    {
        config(['app.env' => 'production', 'app.debug' => false]);
        $this->app->detectEnvironment(fn() => 'production');

        $middleware = new AntiDebuggerMiddleware();
        $request = Request::create('/', 'GET');

        $response = $middleware->handle($request, function () {
            return new Response('<html><head></head><body>Hello</body></html>');
        });

        $this->assertStringContainsString('data-anti-debugger', $response->getContent());
    }

    public function test_anti_debugger_is_disabled_for_api_routes_in_production(): void
    {
        config(['app.env' => 'production']);

        $middleware = new AntiDebuggerMiddleware();
        $request = Request::create('/api/test', 'GET');

        $response = $middleware->handle($request, function () {
            return new Response('{"status": "ok"}', 200, ['Content-Type' => 'application/json']);
        });

        $this->assertStringNotContainsString('data-anti-debugger', $response->getContent());
    }
}
