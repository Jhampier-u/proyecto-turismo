<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Suspender a un cliente echa también a quien ya había entrado. */
class OrganizacionActiva
{
    public const MENSAJE = 'El acceso de tu organización está suspendido. Contacta con quien la administra.';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->organizacion?->activa === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => self::MENSAJE]);
        }

        return $next($request);
    }
}
