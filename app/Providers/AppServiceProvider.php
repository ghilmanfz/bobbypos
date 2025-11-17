<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Blade;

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
        // Customize Filament branding with user info
        Filament::serving(function () {
            // Add custom CSS
            Filament::registerRenderHook(
                'head.end',
                fn (): string => '<link rel="stylesheet" href="' . asset('css/admin-custom.css') . '">'
            );
            
            // Customize brand with user name
            Filament::registerRenderHook(
                'sidebar.start',
                function (): string {
                    $user = auth()->user();
                    $userName = $user ? $user->name : 'Admin';
                    $userRole = $user && $user->roles->isNotEmpty() ? $user->roles->first()->name : 'Staff';
                    return '<div class="custom-user-header text-center">
                        <h2 class="text-lg font-semibold">' . htmlspecialchars($userName) . '</h2>
                        <p class="text-sm opacity-80">' . ucfirst($userRole) . ' • POS System</p>
                    </div>';
                }
            );
        });
    }
}
