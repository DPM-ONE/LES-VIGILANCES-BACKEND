<?php

namespace App\Providers;

use App\Models\FicheNotification;
use App\Policies\FicheNotificationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(FicheNotification::class, FicheNotificationPolicy::class);
    }
}
