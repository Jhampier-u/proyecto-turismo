<?php

namespace App\Providers;

use App\Models\EvaluacionProducto;
use App\Servicios\Actividades;
use App\Servicios\Matriz;
use App\Servicios\Validaciones;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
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
        RateLimiter::for('validacion', fn (Request $r) => Limit::perMinute(20)->by('validacion|' . $r->user()?->id));
        RateLimiter::for('cuenta', fn (Request $r) => Limit::perMinute(10)->by('cuenta|' . $r->user()?->id));

        RateLimiter::for('tutoria', fn (Request $r) => Limit::perMinute(5)->by('tutoria|' . $r->user()?->id));
        RateLimiter::for('certificado', fn (Request $r) => Limit::perMinute(30)->by('certificado|' . $r->ip()));

        // «Ahora mismo» y no «hace 0 segundos».
        Carbon::setHumanDiffOptions(CarbonInterface::JUST_NOW);

        foreach (Matriz::modelos() as $modelo) {
            Event::listen("eloquent.saved: {$modelo}", Validaciones::alGuardar(...));
            Event::listen("eloquent.saved: {$modelo}", Actividades::alGuardar(...));
        }

        foreach (array_keys(Actividades::FILAS) as $modelo) {
            Event::listen("eloquent.saved: {$modelo}", Actividades::alGuardar(...));
            Event::listen("eloquent.deleted: {$modelo}", Actividades::alBorrar(...));
        }
        Event::listen('eloquent.deleted: ' . EvaluacionProducto::class, Actividades::alBorrar(...));
    }
}
