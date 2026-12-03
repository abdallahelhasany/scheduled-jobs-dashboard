<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskRunController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/tasks/{taskState}', [TaskController::class, 'show'])->name('tasks.show');
    Route::post('/tasks/{taskState}/run', [TaskRunController::class, 'store'])->name('tasks.run');
    Route::get('/runs/{taskRun}', [TaskRunController::class, 'show'])->name('runs.show');
    Route::post('/runs/{taskRun}/rerun', [TaskRunController::class, 'rerun'])->name('runs.rerun');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
});
