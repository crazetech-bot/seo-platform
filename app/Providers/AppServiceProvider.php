<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
        Gate::policy(\App\Models\Project::class, \App\Policies\ProjectPolicy::class);

        // Share currentProject with all views when a {project} route parameter exists
        View::composer('layouts.app', function ($view) {
            $project = request()->route('project');
            if ($project instanceof \App\Models\Project) {
                $view->with('currentProject', $project);
            }
        });
    }
}
