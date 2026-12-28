<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Las cuentas creadas antes de las invitaciones no tienen usuario ni aceptaron los términos. */
class DatosCompletos
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->datosCompletos() || $request->routeIs('cuenta.completar*', 'logout', 'terminos', 'privacidad')) {
            return $next($request);
        }

        if ($request->isMethod('GET')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('cuenta.completar');
    }
}
