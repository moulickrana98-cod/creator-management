<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InstagramController;
use App\Http\Controllers\ItemController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::view('/', 'timeline')->name('timeline');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/instagram/{id}/image', [InstagramController::class, 'image'])->whereNumber('id');

    Route::prefix('api')->group(function () {
        Route::get('/content', [ItemController::class, 'index']);
        Route::post('/items', [ItemController::class, 'store']);
        Route::put('/items/{id}', [ItemController::class, 'update'])->whereNumber('id');
        Route::delete('/items/{id}', [ItemController::class, 'destroy'])->whereNumber('id');
        Route::put('/instagram', [InstagramController::class, 'connect']);
        Route::delete('/instagram', [InstagramController::class, 'disconnect']);
        Route::post('/instagram/sync', [InstagramController::class, 'sync']);
    });
});
