<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DecryptionController;
use App\Http\Controllers\EncryptController;
use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

// ── Public / Guest ──────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/',         [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',   [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register',[AuthController::class, 'register'])->name('register.submit');

    // Password reset
    Route::get('/forgot-password',         [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password',        [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}',  [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password',         [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::get('/captcha/refresh', [AuthController::class, 'refreshCaptcha'])->name('captcha.refresh');

// ── Authenticated Staff ──────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    // Logout is accessible to both roles
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Staff-only routes: admin is blocked by StaffMiddleware and redirected
    Route::middleware('staff')->group(function () {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Backup (upload & store)
        Route::prefix('backup')->name('backup.')->group(function () {
            Route::get('/',           [BackupController::class, 'index'])->name('index');
            Route::post('/store',     [BackupController::class, 'store'])->name('store');
            Route::get('/history',    [BackupController::class, 'history'])->name('history');
            Route::delete('/{backup}',[BackupController::class, 'destroy'])->name('destroy');
        });

        // Encrypt (encrypt already-backed-up files)
        Route::prefix('encrypt')->name('encrypt.')->group(function () {
            Route::get('/',      [EncryptController::class, 'index'])->name('index');
            Route::post('/store',[EncryptController::class, 'store'])->name('store');
        });

        // Decrypt
        Route::prefix('decrypt')->name('decrypt.')->group(function () {
            Route::get('/',         [DecryptionController::class, 'index'])->name('index');
            Route::post('/file',    [DecryptionController::class, 'decrypt'])->name('file');
            Route::post('/upload',  [DecryptionController::class, 'decryptUpload'])->name('upload');
        });
    });
});

// ── Admin ────────────────────────────────────────────────────────────────────
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard',       [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/logs/backup',     [Admin\LogController::class, 'backup'])->name('logs.backup');
    Route::get('/logs/encryption', [Admin\LogController::class, 'encryption'])->name('logs.encryption');
    Route::get('/logs/activity',   [Admin\LogController::class, 'activity'])->name('logs.activity');
    Route::get('/users',           [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/toggle-lock', [Admin\UserController::class, 'toggleLock'])->name('users.toggle-lock');
    Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
});




