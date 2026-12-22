<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\BoardColumnController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\ContributionController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ProjectMemberController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskDependencyController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('refresh', [AuthController::class, 'refresh'])->middleware('throttle:30,1');

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

Route::middleware(['auth:api', 'throttle:120,1'])->group(function () {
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

        Route::get('columns', [BoardColumnController::class, 'index'])->middleware('project.role:viewer');
        Route::post('columns', [BoardColumnController::class, 'store'])->middleware('project.role:owner');
        Route::match(['put', 'patch'], 'columns/{column}', [BoardColumnController::class, 'update'])->middleware('project.role:owner')->whereNumber('column');
        Route::delete('columns/{column}', [BoardColumnController::class, 'destroy'])->middleware('project.role:owner')->whereNumber('column');

        Route::get('tasks', [TaskController::class, 'index'])->middleware('project.role:viewer');
        Route::post('tasks', [TaskController::class, 'store'])->middleware('project.role:member');
        Route::get('tasks/{task}', [TaskController::class, 'show'])->middleware('project.role:viewer')->whereNumber('task');
        Route::match(['put', 'patch'], 'tasks/{task}', [TaskController::class, 'update'])->middleware('project.role:member')->whereNumber('task');
        Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->middleware('project.role:member')->whereNumber('task');
        Route::post('tasks/{task}/move', [TaskController::class, 'move'])->middleware('project.role:member')->whereNumber('task');

        Route::get('tasks/{task}/dependencies', [TaskDependencyController::class, 'index'])->middleware('project.role:viewer')->whereNumber('task');
        Route::post('tasks/{task}/dependencies', [TaskDependencyController::class, 'store'])->middleware('project.role:member')->whereNumber('task');
        Route::delete('tasks/{task}/dependencies/{dependsOn}', [TaskDependencyController::class, 'destroy'])->middleware('project.role:member')->whereNumber(['task', 'dependsOn']);

        Route::get('tasks/{task}/comments', [CommentController::class, 'index'])->middleware('project.role:viewer')->whereNumber('task');
        Route::post('tasks/{task}/comments', [CommentController::class, 'store'])->middleware('project.role:member')->whereNumber('task');
        Route::match(['put', 'patch'], 'comments/{comment}', [CommentController::class, 'update'])->middleware('project.role:member')->whereNumber('comment');
        Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->middleware('project.role:member')->whereNumber('comment');

        Route::get('contributions', [ContributionController::class, 'index'])->middleware('project.role:viewer');

        Route::get('activity', [ActivityLogController::class, 'index'])->middleware('project.role:viewer');
    });
});
