<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BoardController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/redirect', [AuthController::class, 'redirect'])->middleware('web');
Route::get('/user', [AuthController::class, 'user'])->middleware('auth:sanctum');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::get('/board', [BoardController::class, 'index']);
Route::post('/board/tiles', [BoardController::class, 'store'])->middleware('auth:sanctum');
Route::delete('/board/tiles/{id}', [BoardController::class, 'destroy'])->middleware('auth:sanctum');
Route::post('/board/spin', [BoardController::class, 'spin'])->middleware('auth:sanctum');
