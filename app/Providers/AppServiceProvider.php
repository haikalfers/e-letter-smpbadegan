<?php

namespace App\Providers;

use App\Http\Middleware\RequireRole;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'web') {
                session()->put('auth_version', $event->user->auth_version);
            }
        });

        Livewire::addPersistentMiddleware([RequireRole::class]);
    }
}
