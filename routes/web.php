<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'FlipPlay API',
        'version' => '1.0.0',
        'message' => 'API aktif. Gunakan prefix /api untuk mengakses endpoint FlipPlay.',
        'media' => url('/api/media'),
        'users' => url('/api/users'),
    ]);
});
