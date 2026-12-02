<?php

namespace App\Providers;

use App\Auth\EncryptedEmailUserProvider;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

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
        Auth::provider('encrypted-users', function ($app, array $config) {
            return new EncryptedEmailUserProvider($app['hash'], $config['model']);
        });

        Gate::define('manage-loans', function ($user) {
            return $user->role === 'admin';
        });


        Gate::define('manage-hardware', function ($user) {
            return $user->role === 'admin';
        });

        Gate::after(function ($user, string $ability, ?bool $result) {
            if ($result === false) {
                Log::warning('Authorization denied.', [
                    'user_id' => $user?->id,
                    'ability' => $ability,
                    'ip' => request()->ip(),
                ]);
            }
        });
    }
}
