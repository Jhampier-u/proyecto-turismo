<?php

namespace App\Http\Middleware;

use App\Servicios\Licencias;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pasado el plazo de una licencia vencida se puede ver y descargar todo, pero no cambiarlo. */
class SoloLectura
{
    /** Lo de cada persona con su cuenta no depende de la licencia. */
    private const SIEMPRE = ['logout', 'profile.*', 'cuenta.*', 'avisos.*', 'password.*', 'codigo*', 'admin.soporte.*', 'formacion.tutoria'];

    private const INICIOS = ['plataforma.inicio', 'admin.dashboard', 'operativo.dashboard'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $request->routeIs(...self::INICIOS)) {
            Licencias::avisarUnaVezAlDia();
        }

        if (! $user?->organizacion?->licencia?->soloLectura()) {
            return $next($request);
        }

        $error = 'La licencia venció: puedes ver y descargar, pero no hacer cambios.';

        if (! $request->isMethodSafe() && ! $request->routeIs(...self::SIEMPRE)) {
            return back()->with('error', $error);
        }

        // Que nadie rellene un formulario que no se va a poder guardar.
        if ($request->isMethodSafe() && $request->routeIs('*.create', 'admin.*.edit', 'operativo.inventarios.edit')) {
            return redirect()->route('dashboard')->with('error', $error);
        }

        return $next($request);
    }
}
