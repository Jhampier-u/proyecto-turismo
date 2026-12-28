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
        // Un contador para cada cosa y cada persona: `throttle:10,1` a secas usa
        // uno solo por conexión, y una oficina entera comparte la suya.
        $cuenta = fn (Request $r) => $r->session()->get('acceso.user_id') ?? $r->ip();
        RateLimiter::for('codigo', fn (Request $r) => Limit::perMinute(10)->by('codigo|' . $cuenta($r)));
        RateLimiter::for('codigo-reenviar', fn (Request $r) => Limit::perMinute(3)->by('reenviar|' . $cuenta($r)));
        RateLimiter::for('invitacion', fn (Request $r) => Limit::perMinute(30)->by('invitacion|' . $r->ip() . '|' . $r->route('token')));
        RateLimiter::for('invitar', fn (Request $r) => Limit::perMinute(20)->by('invitar|' . $r->user()?->id));
        RateLimiter::for('cuenta', fn (Request $r) => Limit::perMinute(10)->by('cuenta|' . $r->user()?->id));
    }
}
