<?php
namespace App\Providers;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
class AuthServiceProvider extends ServiceProvider
{
   public function boot(): void
{
    $this->registerPolicies();

    \Illuminate\Support\Facades\Gate::define('orders.update-status', function($user){
        return in_array($user->role, ['admin','manager']);
    });

    \Illuminate\Support\Facades\Gate::define('orders.send-courier', function($user){
        return in_array($user->role, ['admin','manager','agent']);
    });
}
}
