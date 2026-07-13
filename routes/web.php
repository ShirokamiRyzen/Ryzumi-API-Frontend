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
    $result = [
        'node_name' => $node->name,
        'api_url' => $node->api_url,
        'target_url' => $targetUrl,
        'api_key_preview' => substr($node->api_key, 0, 10) . '***',
    ];

    try {
        $response = \Illuminate\Support\Facades\Http::timeout(15)
            ->withoutVerifying()
            ->withToken($node->api_key)
            ->get($targetUrl);

        $result['http_status'] = $response->status();
        $result['success'] = $response->successful();
        $result['response_size'] = strlen($response->body());
        $result['has_paths'] = isset($response->json()['paths']);

        if ($response->successful()) {
            $json = $response->json();
            $result['top_level_keys'] = array_keys($json);
            if (isset($json['paths'])) {
                $result['path_count'] = count($json['paths']);
                $result['first_3_paths'] = array_slice(array_keys($json['paths']), 0, 3);
            }
        } else {
            $result['response_body_preview'] = substr($response->body(), 0, 500);
        }
    } catch (\Exception $e) {
        $result['error_class'] = get_class($e);
        $result['error_message'] = $e->getMessage();
    }

    // Also test basic connectivity
    try {
        $pingResponse = \Illuminate\Support\Facades\Http::timeout(5)
            ->withoutVerifying()
            ->get($node->api_url);
        $result['base_url_reachable'] = true;
        $result['base_url_status'] = $pingResponse->status();
    } catch (\Exception $e) {
        $result['base_url_reachable'] = false;
        $result['base_url_error'] = $e->getMessage();
    }

    return response()->json($result, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
});
