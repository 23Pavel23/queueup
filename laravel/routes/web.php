<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\QueueSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [QueueSessionController::class, 'index'])->name('sessions.index');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/auth/github', [AuthController::class, 'redirectToGithub'])->name('auth.github');
    Route::get('/auth/github/callback', [AuthController::class, 'handleGithubCallback']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/sessions/create', [QueueSessionController::class, 'create'])->name('sessions.create');
    Route::post('/sessions', [QueueSessionController::class, 'store'])->name('sessions.store');
    Route::delete('/sessions/{session}', [QueueSessionController::class, 'destroy'])->name('sessions.destroy');
    Route::post('/sessions/{session}/close', [QueueSessionController::class, 'close'])->name('sessions.close');

    Route::post('/sessions/{session}/join', [QueueSessionController::class, 'join'])->name('sessions.join');
    Route::post('/sessions/{session}/leave', [QueueSessionController::class, 'leave'])->name('sessions.leave');
    Route::post('/sessions/{session}/call-next', [QueueSessionController::class, 'callNext'])->name('sessions.call-next');
    Route::post('/sessions/{session}/entries/{entry}/done', [QueueSessionController::class, 'markDone'])->name('sessions.entries.done');
    Route::post('/sessions/{session}/entries/{entry}/skip', [QueueSessionController::class, 'skip'])->name('sessions.entries.skip');
});

Route::get('/sessions/{session}', [QueueSessionController::class, 'show'])->name('sessions.show');
