<?php

/**
 * MOVA Framework - Web Routes
 *
 * Register all application HTTP routes here.
 */

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;

// ─────────────────────────────────────────
// Home Page
// ─────────────────────────────────────────

Route::get('/', fn () => view('welcome'))->name('home');
Route::post('/', function () { return 'POST OK'; });
Route::get('/token', function () { return csrf_token(); });
Route::any('/dump', function () { return json_encode(['post' => $_POST, 'get' => $_GET, 'method' => $_SERVER['REQUEST_METHOD'], 'cookie' => $_COOKIE]); });

// ─────────────────────────────────────────
// Auth Routes (Guest Only)
// ─────────────────────────────────────────

Route::group(['middleware' => ['guest']], function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetPassword'])->name('password.reset.form');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.reset');
});

// ─────────────────────────────────────────
// Logout
// ─────────────────────────────────────────

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ─────────────────────────────────────────
// Protected Routes
// ─────────────────────────────────────────

Route::group(['middleware' => ['auth']], function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});