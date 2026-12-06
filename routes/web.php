<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/logout', [AuthController::class, 'logout']);

Route::get('/', function (Request $request) {
    if (!$request->session()->has('auth_user')) {
        return redirect()->route('login');
    }

    return view('sim_terpadu', [
        'authUser' => $request->session()->get('auth_user'),
    ]);
})->name('dashboard');