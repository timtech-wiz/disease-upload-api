<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    // CSV Upload
    Route::post('/upload',        [UploadController::class, 'upload']);
    Route::get('/upload/{id}',    [UploadController::class, 'status']);
    Route::get('/uploads',        [UploadController::class, 'index']);

});
