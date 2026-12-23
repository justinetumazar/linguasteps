<?php

namespace App\Providers;

use App\Services\CourseRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Shared, so the lesson files are read only once per request.
        $this->app->singleton(CourseRepository::class, fn () => new CourseRepository(base_path('content')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
