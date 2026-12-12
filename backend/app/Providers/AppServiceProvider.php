<?php

namespace App\Providers;

use App\Models\BoardColumn;
use App\Models\Comment;
use App\Models\Project;
use App\Models\User;
use App\Models\Task;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Login, register and refresh: 10 tries a minute per IP and email.
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip().'|'.mb_strtolower((string) $request->input('email')));
        });

        // Short names in activity_logs.subject_type instead of class names.
        Relation::morphMap([
            'project' => Project::class,
            'user' => User::class,
            'column' => BoardColumn::class,
            'task' => Task::class,
            'comment' => Comment::class,
        ]);

        // IDs in URLs are numbers; anything else is a 404, not a database error.
        Route::patterns(['project' => '[0-9]+', 'user' => '[0-9]+', 'column' => '[0-9]+', 'task' => '[0-9]+', 'comment' => '[0-9]+', 'dependsOn' => '[0-9]+']);

        // Columns, tasks and comments of a deleted project are gone too.
        Route::bind('column', fn ($id) => BoardColumn::whereHas('project')->findOrFail($id));
        Route::bind('task', fn ($id) => Task::whereHas('project')->findOrFail($id));
        Route::bind('dependsOn', fn ($id) => Task::findOrFail($id));
        Route::bind('comment', fn ($id) => Comment::whereHas('task.project')->findOrFail($id));
    }
}
