<?php

namespace App\Providers;

use App\Models\PengajuanIzin;
use App\Models\SesiPresensi;
use App\Policies\PengajuanIzinPolicy;
use App\Policies\SesiPresensiPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Gate::policy(SesiPresensi::class, SesiPresensiPolicy::class);
        Gate::policy(PengajuanIzin::class, PengajuanIzinPolicy::class);
    }
}
