<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ProjectMemberController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('refresh', [AuthController::class, 'refresh']);

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:api')->group(function () {
    Route::get('projects', [ProjectController::class, 'index']);
    Route::post('projects', [ProjectController::class, 'store']);

    Route::prefix('projects/{project}')->group(function () {
        Route::get('/', [ProjectController::class, 'show'])->middleware('project.role:viewer');
        Route::match(['put', 'patch'], '/', [ProjectController::class, 'update'])->middleware('project.role:owner');
        Route::delete('/', [ProjectController::class, 'destroy'])->middleware('project.role:owner');

        Route::get('members', [ProjectMemberController::class, 'index'])->middleware('project.role:viewer');
        Route::post('members', [ProjectMemberController::class, 'store'])->middleware('project.role:owner');
        Route::patch('members/{user}', [ProjectMemberController::class, 'update'])->middleware('project.role:owner')->whereNumber('user');
        Route::delete('members/{user}', [ProjectMemberController::class, 'destroy'])->middleware('project.role:viewer')->whereNumber('user');
    });
});
