<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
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
        // Tautan halaman memakai tampilan sendiri agar keterangannya berbahasa
        // Indonesia dan tombolnya cukup besar untuk pengguna lanjut usia.
        Paginator::defaultView('komponen.paginasi');
        Paginator::defaultSimpleView('komponen.paginasi');

        // Semua tautan dan pengalihan memakai HTTPS bila dipasang di server
        // yang sudah memiliki sertifikat, termasuk di belakang proxy.
        if (filter_var(env('APP_FORCE_HTTPS', false), FILTER_VALIDATE_BOOL)) {
            URL::forceScheme('https');
        }
    }
}
