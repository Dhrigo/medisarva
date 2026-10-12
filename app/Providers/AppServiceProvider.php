<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Kemkes\TransportKemkes;
use App\Services\Kemkes\TransportKemkesHttp;
use App\Services\Kemkes\TransportSatuSehat;
use App\Services\Kemkes\TransportSatuSehatHttp;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Transport bridging: interface koneksi antrean ke driver HTTP nyata.
        // Driver memunculkan galat bernama bila kredensial belum terisi, jadi
        // diam-diam perang tanpa kredensial terhindar.
        $this->app->bind(TransportSatuSehat::class, TransportSatuSehatHttp::class);

        $this->app->bind(TransportKemkes::class, TransportKemkesHttp::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Otorisasi granular mengikuti rantai User -> Posker -> Role -> Permission.
        // Gate::before dipakai agar $user->can('lab.hasil_create') bekerja tanpa
        // perlu mendaftarkan abilities satu per satu. Model User sudah
        // mengimplementasikan HasRoles Spatie, namun role di sana berasal dari
        // posker (bukan assignment langsung), jadi peran tersebut tidak otomatis terbaca oleh Gate.
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasIzin($ability) ? true : null;
        });

        // if (config('app.env') === 'local') {
        //     URL::forceScheme('https');
        // }
    }
}
