<?php

namespace App\Providers;

use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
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
        View::composer('admin.layouts.app', function ($view): void {
            if (Auth::check()) {
                $adminId = Auth::id();
                $adminLatestNotifications = Notification::query()
                    ->where('user_id', $adminId)
                    ->orderByDesc('created_at')
                    ->orderByDesc('ntf_id')
                    ->limit(5)
                    ->get();
                $adminUnreadNotificationsCount = Notification::query()
                    ->where('user_id', $adminId)
                    ->where('is_read', false)
                    ->count();
            } else {
                $adminLatestNotifications = collect();
                $adminUnreadNotificationsCount = 0;
            }

            $view->with([
                'adminLatestNotifications' => $adminLatestNotifications,
                'adminUnreadNotificationsCount' => $adminUnreadNotificationsCount,
            ]);
        });
    }
}
