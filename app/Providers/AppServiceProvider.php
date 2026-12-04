<?php

namespace App\Providers;

use App\Auth\DemoUserProvider;
use App\Services\Kms\DemoStore;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Database placeholder modul KMS Personalisasi (berkas JSON)
        $this->app->singleton(DemoStore::class, fn () => new DemoStore(config('kms.store_path')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        // Login sementara dengan akun placeholder (lihat config/auth.php & config/kms.php)
        Auth::provider('kms-demo', fn ($app) => new DemoUserProvider($app->make(DemoStore::class), $app['hash']));
    }
}
