<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [];

    public function boot(): void
    {
        // Super admin uchun hamma narsa ruxsat
        Gate::before(fn (User $u) => $u->superAdminmi() ? true : null);

        // Qolgan rollar: config/ruxsatlar.php bo'yicha
        foreach (User::RUXSATLAR as $ruxsat) {
            Gate::define($ruxsat, fn (User $u) => $u->ruxsatBor($ruxsat));
        }
    }
}
