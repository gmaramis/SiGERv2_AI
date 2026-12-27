<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Batas per akun ketat; batas per IP longgar karena jemaat sering memakai Wi-Fi gereja yang sama.
        RateLimiter::for('api-login', fn (Request $request) => [
            Limit::perMinute(6)->by('akun:'.sha1(json_encode([$request->input('email'), $request->input('phone')])).'|'.$request->ip()),
            Limit::perMinute(60)->by('ip:'.$request->ip()),
        ]);
    }
}
