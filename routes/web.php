<?php

use App\Http\Controllers\EventsController;
use App\Http\Controllers\PlanningPokerController;
use App\Http\Controllers\RoomApiController;
use Illuminate\Support\Facades\Route;

// 頁面
Route::get('/', [PlanningPokerController::class, 'index'])->name('poker.index');
Route::get('/room/{code}', [PlanningPokerController::class, 'show'])->name('poker.room');
Route::redirect('/host/{code}', '/room/{code}'); // 舊的主持人網址

Route::middleware('throttle:120,1')->group(function () {
    Route::post('/create-room', [PlanningPokerController::class, 'store'])->name('poker.create');
    Route::post('/join-room', [PlanningPokerController::class, 'find'])->name('poker.find');
    Route::post('/room/{code}/join', [PlanningPokerController::class, 'join'])->name('poker.join');
});
Route::post('/join-host', [PlanningPokerController::class, 'claimHost'])
    ->middleware('throttle:30,1')->name('poker.claim-host');

// 房間內操作
Route::prefix('/api/rooms/{code}')->controller(RoomApiController::class)->group(function () {
    Route::get('/', 'show');
    Route::post('/vote', 'vote');
    Route::put('/me', 'updateMe');
    Route::post('/leave', 'leave');
    Route::post('/reveal', 'reveal');
    Route::post('/restart', 'restart');
    Route::post('/next', 'next');
    Route::put('/settings', 'configure');
    Route::post('/timer', 'timer');
    Route::delete('/members/{member}', 'removeMember');
    Route::post('/items', 'addItems');
    Route::post('/items/{item}/select', 'selectItem');
    Route::delete('/items/{item}', 'removeItem');
    Route::get('/export', 'export');
});

// 原有的事件路由
Route::get('/event', [EventsController::class, 'show']);
