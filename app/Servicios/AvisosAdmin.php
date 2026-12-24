<?php

namespace App\Servicios;

use App\Models\Zona;
use Illuminate\Support\Collection;

/**
 * Qué zonas necesitan que alguien haga algo, de lo más a lo menos urgente.
 *
 * No consulta nada: recibe el progreso (EstadoZona::progresoDe) y las fechas
 * (UltimaEdicion::deZonas) ya cargados.
 */
final class AvisosAdmin
{
    public const DIAS_PARADA = 30;

    /**
     * @param  Collection<int, Zona> $zonas con `jefe` cargado
     * @return list<array{tipo: string, zona: Zona, texto: string}>
     */
    public static function de(Collection $zonas, array $progreso, array $ediciones): array
    {
        $porTipo = ['sin_jefe' => [], 'por_validar' => [], 'parada' => []];

        foreach ($zonas as $zona) {
            // Sin jefe, lo demás es consecuencia: no hay quien valide.
            if ($zona->jefe === null) {
                $porTipo['sin_jefe'][] = self::aviso('sin_jefe', $zona, 'Sin jefe: nadie puede validar sus matrices.');

                continue;
            }

            $p = $progreso[$zona->id];

            if ($p['borradores'] > 0) {
                $cuantas = $p['borradores'] === 1 ? '1 matriz' : "{$p['borradores']} matrices";
                $porTipo['por_validar'][] = self::aviso('por_validar', $zona, "{$cuantas} por validar · jefe {$zona->jefe->name}");
            }

            $empezada = $p['hechas'] + $p['borradores'] > 0;
            $completa = $p['hechas'] >= $p['total'];
            $edicion  = $ediciones[$zona->id];

            if ($empezada && ! $completa && $edicion !== null) {
                $dias = (int) $edicion['fecha']->diffInDays(now());

                if ($dias > self::DIAS_PARADA) {
                    $porTipo['parada'][] = self::aviso('parada', $zona, "Sin cambios desde hace {$dias} días.");
                }
            }
        }

        return array_merge(...array_values($porTipo));
    }

    private static function aviso(string $tipo, Zona $zona, string $texto): array
    {
        return ['tipo' => $tipo, 'zona' => $zona, 'texto' => $texto];
    }
}
