<?php

use App\Http\Controllers\Api\AiChatController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LanguageController;
use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/lang/{locale}', [LanguageController::class, 'switch'])->name('lang.switch');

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

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
});

Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

Route::get('/terms', function () {
    return view('pages.terms');
})->name('terms');

Route::get('/privacy', function () {
    return view('pages.privacy');
})->name('privacy');

Route::get('/whitelist-ip-checker', function () {
    return view('pages.ip-check');
})->name('whitelist-ip-checker');

Route::get('/pricing', function () {
    return view('pages.pricing');
})->name('pricing');

Route::get('/docs', function () {
    return view('pages.docs');
})->name('docs');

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

    Route::get('/dashboard/warns', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.warns.index');
    })->name('dashboard.warns');

    Route::get('/dashboard/my-warns', function () {
        return view('dashboards.warns.my-warn');
    })->name('dashboard.my-warns');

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

    Route::get('/dashboard/s3-config', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.s3.index');
    })->name('dashboard.s3-config');

    Route::get('/dashboard/plans', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.plans.index');
    })->name('dashboard.plans');

    Route::get('/dashboard/ip-users', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.ip-users.index');
    })->name('dashboard.ip-users');

    Route::get('/dashboard/my-plan', function () {
        return view('dashboards.plans.my-plan');
    })->name('dashboard.my-plan');

    Route::get('/dashboard/pay/{planId}', [PaymentController::class, 'checkout'])->name('dashboard.pay');
    Route::post('/dashboard/pay/{planId}', [PaymentController::class, 'processPayment'])->name('dashboard.pay.process');

    Route::get('/dashboard/routes', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.routes.index');
    })->name('dashboard.routes');

    Route::get('/dashboard/logs', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.logs.index');
    })->name('dashboard.logs');

    Route::get('/dashboard/ips', function () {
        return view('dashboards.ips.index');
    })->name('dashboard.ips');

    Route::get('/dashboard/ip-check', function () {
        return view('dashboards.ip-check.index');
    })->name('dashboard.ip-check');

    Route::get('/dashboard/services/{tag}', function ($tag) {
        return view('dashboards.services.index', compact('tag'));
    })->name('dashboard.services');

    Route::get('/dashboard/users/edit/{user}', function (User $user) {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.users.edit', compact('user'));
    })->name('dashboard.users.edit');

    Route::get('/dashboard/change-password', function () {
        return view('dashboards.change-password');
    })->name('password.force-change');

    Route::get('/dashboard/profile', function () {
        return view('dashboards.profile');
    })->name('dashboard.profile');

    Route::get('/dashboard/profile/google/bind', [GoogleAuthController::class, 'redirectForBind'])->name('auth.google.bind');

    Route::post('/dashboard/ai-chat', [AiChatController::class, 'send'])
        ->middleware('throttle:30,1')
        ->name('dashboard.ai-chat.send');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect('/dashboard');
    })->middleware(['signed'])->name('verification.verify');

    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('/');
    })->name('logout');
});

