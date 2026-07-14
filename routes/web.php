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

    Route::get('/dashboard/plans', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.plans.index');
    })->name('dashboard.plans');

    Route::get('/dashboard/my-plan', function () {
        return view('dashboards.plans.my-plan');
    })->name('dashboard.my-plan');

    Route::get('/dashboard/routes', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.routes.index');
    })->name('dashboard.routes');

    Route::get('/dashboard/ips', function () {
        return view('dashboards.ips.index');
    })->name('dashboard.ips');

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

