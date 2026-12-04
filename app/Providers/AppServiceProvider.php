<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(\App\Support\TenantContext::class, function () {
            return new \App\Support\TenantContext();
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Partager les notifications avec toutes les vues (avec cache)
        view()->composer(['layouts.tw.partials.topbar', 'layouts.tw.partials.sidebar'], function ($view) {
            $user = auth()->user();
            if ($user) {
                // Utiliser le service avec cache intégré
                $view->with('notificationCount', \App\Services\NotificationService::compterNonLues($user->id));
                $view->with('notifications', \App\Services\NotificationService::getNotifications($user->id, 5));
            } else {
                $view->with('notificationCount', 0);
                $view->with('notifications', collect());
            }
        });
    }
}
