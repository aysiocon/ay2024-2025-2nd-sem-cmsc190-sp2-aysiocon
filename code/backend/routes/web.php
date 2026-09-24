<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// AUTH
Route::post('/createtoken', [AuthController::class, 'requestToken']);
Route::post('/same/login', [AuthController::class, 'login']);
Route::post('/login', [AuthController::class, 'diffLogin']);
Route::post('/same/logout', [AuthController::class, 'logout']);
// Route::post('/logout', [AuthController::class, 'diffLogout']);

