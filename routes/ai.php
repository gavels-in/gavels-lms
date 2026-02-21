<?php

use App\Http\Controllers\StudentAIChatController;
use App\Http\Controllers\AdminAIChatController;
use Illuminate\Support\Facades\Route;

/* |-------------------------------------------------------------------------- | AI Service Routes |-------------------------------------------------------------------------- */

Route::prefix('ai')->name('ai.')->group(function () {
    Route::post('/chat', [\App\Http\Controllers\AIChatController::class , 'chat'])->name('chat.public');

    // Student Routes
    Route::middleware(['auth', 'student'])->prefix('student')->name('student.')->group(function () {
            Route::post('/chat', [StudentAIChatController::class , 'chat'])
                ->middleware(['throttle:ai_chat_strict', 'throttle:ai_chat_hourly'])
                ->name('chat');
            Route::get('/sessions/{session}/history', [StudentAIChatController::class , 'history'])->name('history');
        }
        );

        // Admin Routes
        Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
            Route::get('/sessions', [AdminAIChatController::class , 'index'])->name('sessions.index');
            Route::get('/sessions/{session}', [AdminAIChatController::class , 'show'])->name('sessions.show');
            Route::delete('/sessions/{session}', [AdminAIChatController::class , 'deleteSession'])->name('sessions.delete');
            Route::delete('/messages/{message}', [AdminAIChatController::class , 'deleteMessage'])->name('messages.delete');
        }
        );
    });
