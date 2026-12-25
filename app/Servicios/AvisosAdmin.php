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
     * @param  array $progreso el de Diagnóstico
     * @param  array $producto el de Producto (EstadoProducto::progresoDe)
     * @return list<array{tipo: string, zona: Zona, texto: string}>
     */
    public static function de(Collection $zonas, array $progreso, array $ediciones, array $producto = []): array
    {
        $porTipo = ['sin_jefe' => [], 'por_validar' => [], 'parada' => []];

        foreach ($zonas as $zona) {
            // Sin jefe, lo demás es consecuencia: no hay quien valide. Lo
            // mismo si el que tiene perdió el rol, que es lo que mira validar.
            if (! $zona->jefe?->esJefe()) {
                $motivo = $zona->jefe === null ? 'Sin jefe' : "{$zona->jefe->name} ya no tiene el rol de jefe";
                $porTipo['sin_jefe'][] = self::aviso('sin_jefe', $zona, "{$motivo}: nadie puede validar sus matrices.");

                continue;
            }

            $modulos    = array_filter([$progreso[$zona->id], $producto[$zona->id] ?? null]);
            $borradores = array_sum(array_column($modulos, 'borradores'));

            if ($borradores > 0) {
                $cuantas = $borradores === 1 ? '1 matriz' : "{$borradores} matrices";
                $porTipo['por_validar'][] = self::aviso('por_validar', $zona, "{$cuantas} en borrador · jefe {$zona->jefe->name}");
            }

            // Por módulo: una zona con el Diagnóstico terminado no está parada
            // por no haber empezado Producto.
            $aMedias = array_filter(
                $modulos,
                fn(array $p) => $p['hechas'] + $p['borradores'] > 0 && $p['hechas'] < $p['total']
            );
            $edicion = $ediciones[$zona->id];

            if ($aMedias !== [] && $edicion !== null) {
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
