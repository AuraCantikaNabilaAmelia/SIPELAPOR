<?php

namespace App\Providers;

use App\Models\LaporanBulanan;
use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Policies\LaporanBulananPolicy;
use App\Policies\PegawaiPolicy;
use App\Policies\SekolahPolicy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(Sekolah::class, SekolahPolicy::class);
        Gate::policy(Pegawai::class, PegawaiPolicy::class);
        Gate::policy(LaporanBulanan::class, LaporanBulananPolicy::class);

        // Hanya tanggal yang di-Indonesia-kan; pesan validasi tetap memakai locale aplikasi.
        Carbon::setLocale('id');
    }
}
