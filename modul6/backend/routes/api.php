<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CollectionController;
use App\Http\Controllers\Api\CreatorMediaController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\UserCollectionController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:api')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

Route::get('media', [MediaController::class, 'index']);
Route::get('media/{media}', [MediaController::class, 'show']);

Route::middleware('auth:api')->group(function (): void {
    Route::get('users/{user}/collection', [UserCollectionController::class, 'index']);
    Route::post('users/{user}/collection/{media}', [UserCollectionController::class, 'attach']);
    Route::delete('users/{user}/collection/{media}', [UserCollectionController::class, 'detach']);

    Route::get('collections', [CollectionController::class, 'index']);
    Route::post('collections', [CollectionController::class, 'store']);
    Route::get('collections/{collection}', [CollectionController::class, 'show']);
    Route::post('collections/{collection}/media/{media}', [CollectionController::class, 'addMedia']);
    Route::delete('collections/{collection}/media/{media}', [CollectionController::class, 'removeMedia']);

    Route::prefix('creator')->middleware('creator')->group(function (): void {
        Route::apiResource('media', CreatorMediaController::class)
            ->parameters(['media' => 'media']);
    });
});
