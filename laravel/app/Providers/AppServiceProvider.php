<?php

namespace App\Providers;

use App\Models\Message;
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
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $view->with('unreadNotificationCount', $user?->notifications()->where('is_read', false)->count() ?? 0);
            $view->with('unreadMessageCount', $user
                ? Message::whereNull('read_at')->where('sender_id', '!=', $user->id)
                    ->whereHas('conversation', fn ($query) => $query
                        ->where('student_id', $user->id)->orWhere('company_id', $user->id))->count()
                : 0);
        });
    }
}
