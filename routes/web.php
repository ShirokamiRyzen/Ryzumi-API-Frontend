<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    Route::get('/register', function () {
        return view('auth.register');
    })->name('register');

    Route::get('/forgot-password', function () {
        return view('auth.forgot-password');
    })->name('password.request');

    Route::get('/reset-password/{token}', function ($token) {
        return view('auth.reset-password', ['token' => $token, 'email' => request()->email]);
    })->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboards.homes.index');
    })->name('dashboard');

    Route::get('/dashboard/users', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.users.index');
    })->name('dashboard.users');

    Route::get('/dashboard/users/add', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.users.add');
    })->name('dashboard.users.add');

    Route::get('/dashboard/backend-config', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.configs.index');
    })->name('dashboard.backend-config');

    Route::get('/dashboard/services/{tag}', function ($tag) {
        return view('dashboards.services.index', compact('tag'));
    })->name('dashboard.services');

    Route::get('/dashboard/users/edit/{user}', function (\App\Models\User $user) {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.users.edit', compact('user'));
    })->name('dashboard.users.edit');

    Route::get('/dashboard/change-password', function () {
        return view('dashboards.change-password');
    })->name('password.force-change');

    Route::get('/email/verify/{id}/{hash}', function (\Illuminate\Foundation\Auth\EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect('/dashboard');
    })->middleware(['signed'])->name('verification.verify');

    Route::post('/logout', function () {
        auth()->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('/');
    })->name('logout');
});

// TEMPORARY DEBUG ROUTE - remove after fixing
Route::get('/debug-swagger', function () {
    $node = \App\Models\BackendConfig::where('is_active', true)->first();

    if (!$node) {
        return response()->json(['error' => 'No active backend node found'], 404);
    }

    $targetUrl = $node->api_url . '/api/misc/api-route-list';
    $fullKey = $node->api_key;
    $result = [
        'node_name' => $node->name,
        'api_url' => $node->api_url,
        'target_url' => $targetUrl,
        'api_key_full' => $fullKey,
        'api_key_length' => strlen($fullKey),
        'api_key_has_whitespace' => $fullKey !== trim($fullKey),
        'api_key_hex_check' => bin2hex(substr($fullKey, 0, 3)) . '...' . bin2hex(substr($fullKey, -3)),
    ];

    // Test 1: Bearer token (current method)
    try {
        $response = \Illuminate\Support\Facades\Http::timeout(15)
            ->withoutVerifying()
            ->withToken($fullKey)
            ->get($targetUrl);
        $result['test_bearer'] = [
            'status' => $response->status(),
            'body' => substr($response->body(), 0, 300),
        ];
    } catch (\Exception $e) {
        $result['test_bearer'] = ['error' => $e->getMessage()];
    }

    // Test 2: Query parameter
    try {
        $response = \Illuminate\Support\Facades\Http::timeout(15)
            ->withoutVerifying()
            ->get($targetUrl . '?apikey=' . $fullKey);
        $result['test_query_param'] = [
            'status' => $response->status(),
            'body' => substr($response->body(), 0, 300),
        ];
    } catch (\Exception $e) {
        $result['test_query_param'] = ['error' => $e->getMessage()];
    }

    // Test 3: x-api-key header
    try {
        $response = \Illuminate\Support\Facades\Http::timeout(15)
            ->withoutVerifying()
            ->withHeaders(['x-api-key' => $fullKey])
            ->get($targetUrl);
        $result['test_x_api_key'] = [
            'status' => $response->status(),
            'body' => substr($response->body(), 0, 300),
        ];
    } catch (\Exception $e) {
        $result['test_x_api_key'] = ['error' => $e->getMessage()];
    }

    // Test 4: No auth at all (check if endpoint is public)
    try {
        $response = \Illuminate\Support\Facades\Http::timeout(15)
            ->withoutVerifying()
            ->get($targetUrl);
        $result['test_no_auth'] = [
            'status' => $response->status(),
            'body' => substr($response->body(), 0, 300),
        ];
    } catch (\Exception $e) {
        $result['test_no_auth'] = ['error' => $e->getMessage()];
    }

    return response()->json($result, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
});
