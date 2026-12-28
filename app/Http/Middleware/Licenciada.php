<?php

namespace App\Http\Middleware;

use App\Matrices\Registro;
use App\Models\Licencia;
use App\Models\SolicitudValidacion;
use App\Models\Zona;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Cierra las matrices que la licencia del cliente no incluye. Sus datos no se tocan. */
class Licenciada
{
    public function handle(Request $request, Closure $next): Response
    {
        $clave = self::clave($request->route());
        $zona  = $clave === null ? null : Zona::find($request->route('zona'));

        if ($zona === null || $zona->incluye($clave)) {
            return $next($request);
        }

        return redirect()->route('operativo.zona.panel', $zona->id)->with('error', isset(Registro::ENTRADAS[$clave])
            ? Registro::ENTRADAS[$clave]['nombre'] . ' no está incluida en la licencia.'
            : 'El módulo Producto está en desarrollo y todavía no está disponible.');
    }

    /** De qué matriz es una ruta de la zona, o null si no es de ninguna. */
    public static function clave(Route $ruta): ?string
    {
        if (is_string($matriz = $ruta->parameter('matriz'))) {
            return $matriz;
        }

        $solicitud = $ruta->parameter('solicitud');

        if ($solicitud !== null) {
            return $solicitud instanceof SolicitudValidacion ? $solicitud->matriz : SolicitudValidacion::find($solicitud)?->matriz;
        }

        $nombre = (string) $ruta->getName();

        if (str_starts_with($nombre, 'operativo.producto.')) {
            return Licencia::PRODUCTO;
        }

        foreach (Registro::ENTRADAS as $clave => $entrada) {
            if (str_starts_with($nombre, Str::beforeLast(reset($entrada['rutas']), '.') . '.')) {
                return $clave;
            }
        }

        return null;
    }
}
