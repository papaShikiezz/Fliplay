<?php

use App\Http\Controllers\Api\CollectionController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\RecommendationController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'FlipPlay API',
        'version' => '1.0.0',
        'description' => 'REST API katalog dan koleksi media FlipPlay (Laravel 12).',
        'endpoints' => [
            'media' => url('/api/media'),
            'users' => url('/api/users'),
        ],
    ]);
});

Route::apiResource('media', MediaController::class)->parameters(['media' => 'media']);
Route::apiResource('users', UserController::class)->only(['index', 'show']);

Route::get('users/{user}/collection', [CollectionController::class, 'index']);
Route::post('users/{user}/collection', [CollectionController::class, 'store']);
Route::patch('users/{user}/collection/{media}', [CollectionController::class, 'update']);
Route::delete('users/{user}/collection/{media}', [CollectionController::class, 'destroy']);

Route::get('users/{user}/recommendations', [RecommendationController::class, 'index']);
