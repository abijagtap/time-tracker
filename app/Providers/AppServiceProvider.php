<?php

namespace App\Providers;

use App\Models\TimeEntry;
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
        View::composer('layout', function ($view) {
            if (! auth()->check()) {
                return;
            }

            $timers = $view->getData()['timers'] ?? TimeEntry::where('user_id', auth()->id())
                ->where('is_manual', false)->whereNull('ended_at')
                ->with(['breaks' => fn ($query) => $query->whereNull('ended_at')])->get();

            $view->with('navTimer', $timers->first(fn ($timer) => $timer->isBlocking()));
        });
    }
}
