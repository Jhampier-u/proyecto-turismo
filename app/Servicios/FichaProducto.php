<?php

namespace App\Servicios;

use App\Matrices\Producto\Catalogo;
use App\Models\Licencia;
use App\Models\User;
use App\Models\Zona;

/** Los datos de la ficha PDF de Producto: solo lo validado, como la de Diagnóstico. */
final class FichaProducto
{
    public static function datos(Zona $zona, User $usuario): array
    {
        $zona->loadMissing('lugar.provincia', 'jefe', 'equipo');

        $estado     = new EstadoProducto($zona, $usuario);
        $resumen    = [];
        $secciones  = [];
        $pendientes = [];

        foreach ($zona->incluye(Licencia::PRODUCTO) ? Catalogo::ENTRADAS : [] as $clave => $entrada) {
            $validadas = $estado->validadas($clave);

            if ($validadas->isEmpty()) {
                $pendientes[] = $entrada['nombre'];

                continue;
            }

            foreach ($validadas as $evaluacion) {
                $resultado = $evaluacion->resultado();

                // Validar exige todas las respuestas; esto solo pasa si después
                // cambia el instrumento.
                if ($resultado === null) {
                    $pendientes[] = $entrada['nombre'];

                    continue;
                }

                $nombre      = $entrada['nombre'] . ($evaluacion->nombre !== '' ? ": {$evaluacion->nombre}" : '');
                $resumen[]   = ['nombre' => $nombre, 'veredicto' => $resultado->resumen()];
                $secciones[] = [
                    'clave'         => $clave,
                    'nombre'        => $nombre,
                    'bloques'       => $resultado->bloques,
                    'observaciones' => $evaluacion->observaciones,
                    'mejoras'       => $evaluacion->acciones_mejora,
                ];
            }
        }

        return [
            'zona'       => $zona,
            'resumen'    => $resumen,
            'secciones'  => $secciones,
            'pendientes' => array_values(array_unique($pendientes)),
            'generada'   => now()->setTimezone(FichaZona::ZONA_HORARIA),
        ];
    }
}
