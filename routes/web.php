<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'Fashion Marketplace Demo API',
        'docs' => url('/api/health'),
        'frontend' => config('app.frontend_url'),
    ]);
});
