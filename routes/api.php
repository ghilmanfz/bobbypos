<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Customer API routes
Route::middleware('auth:web')->group(function () {
    Route::prefix('customers')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\CustomerController::class, 'index']);
        Route::post('/', [App\Http\Controllers\Api\CustomerController::class, 'store']);
        Route::get('/search', [App\Http\Controllers\Api\CustomerController::class, 'search']);
        Route::get('/{id}', [App\Http\Controllers\Api\CustomerController::class, 'show']);
        Route::put('/{id}', [App\Http\Controllers\Api\CustomerController::class, 'update']);
        Route::delete('/{id}', [App\Http\Controllers\Api\CustomerController::class, 'destroy']);
    });
});
