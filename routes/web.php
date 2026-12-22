<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InstagramController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1,register');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/forgot-password', [PasswordController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'sendLink'])->middleware('throttle:6,1,forgot')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:10,1,reset')->name('password.store');
});

// Up to 18 digits: longer numbers do not fit in a database id.
Route::pattern('id', '[0-9]{1,18}');

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/change-password', [PasswordController::class, 'showChange'])->name('password.change');
    Route::post('/change-password', [PasswordController::class, 'change'])->middleware('throttle:6,1,change')->name('password.update');
    Route::get('/verify-email', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/verify-email', [VerificationController::class, 'verify'])->middleware('throttle:20,1,verify')->name('verification.verify');
    // Each new code allows a few guesses, so new codes are limited too.
    Route::post('/verify-email/send', [VerificationController::class, 'send'])->middleware('throttle:5,60,verify-send')->name('verification.send');
});

Route::middleware(['auth', 'auth.session', 'verified'])->group(function () {
    Route::view('/', 'timeline')->name('timeline');
    Route::get('/instagram/{id}/image', [InstagramController::class, 'image']);

    Route::prefix('api')->group(function () {
        Route::get('/content', [ItemController::class, 'index']);
        Route::post('/items', [ItemController::class, 'store']);
        Route::put('/items/{id}', [ItemController::class, 'update']);
        Route::delete('/items/{id}', [ItemController::class, 'destroy']);
        Route::put('/instagram', [InstagramController::class, 'connect']);
        Route::delete('/instagram', [InstagramController::class, 'disconnect']);
        Route::post('/instagram/sync', [InstagramController::class, 'sync']);
    });
});
