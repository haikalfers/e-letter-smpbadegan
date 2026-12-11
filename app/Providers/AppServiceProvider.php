<?php

namespace App\Providers;

use App\Http\Middleware\RequireRole;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addPersistentMiddleware([RequireRole::class]);
    }
}
