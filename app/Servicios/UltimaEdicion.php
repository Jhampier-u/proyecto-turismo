<?php

namespace App\Servicios;

use App\Matrices\Registro;
use App\Models\EvaluacionProducto;
use App\Models\Inventario;
use App\Models\Involucrado;
use App\Models\SitioFrecuentacion;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Cuándo se tocó cada zona por última vez, y quién lo hizo si se sabe.
 *
 * Las evaluaciones guardan autor; los actores, los sitios y el inventario no
 * guardan quién los EDITÓ. Se miran igual, porque editar un actor no toca la
 * configuración de su lista y sin ellos una zona con trabajo diario parecería
 * parada; cuando la fecha viene de ahí, `quien` es null y no un nombre
 * supuesto. Borrar una fila no deja huella: es el límite de este dato.
 */
final class UltimaEdicion
{
    private const SIN_AUTOR = [Involucrado::class, SitioFrecuentacion::class, Inventario::class];

    /** @return array<int, ?array{fecha: Carbon, quien: ?string}> por zona_id */
    public static function deZonas(Collection $zonas): array
    {
        $ids     = $zonas->pluck('id');
        $ultimas = $ids->mapWithKeys(fn(int $id) => [$id => null])->all();

        $anotar = function (int $zonaId, ?string $fecha, ?int $userId) use (&$ultimas): void {
            if ($fecha === null) {
                return;
            }

            $fecha = Carbon::parse($fecha);

            if ($ultimas[$zonaId] === null || $fecha->gt($ultimas[$zonaId]['fecha'])) {
                $ultimas[$zonaId] = ['fecha' => $fecha, 'user_id' => $userId];
            }
        };

        // toBase(): interesan tres columnas, no diez modelos con sus casts.
        $modelos = [...array_column(Registro::matrices(), 'modelo'), EvaluacionProducto::class];

        foreach ($modelos as $modelo) {
            $filas = $modelo::whereIn('zona_id', $ids)->toBase()->get(['zona_id', 'user_id', 'updated_at']);

            foreach ($filas as $fila) {
                $anotar($fila->zona_id, $fila->updated_at, $fila->user_id);
            }
        }

        foreach (self::SIN_AUTOR as $modelo) {
            $filas = $modelo::whereIn('zona_id', $ids)->toBase()
                ->groupBy('zona_id')
                ->selectRaw('zona_id, max(updated_at) as ultima')
                ->get();

            foreach ($filas as $fila) {
                $anotar($fila->zona_id, $fila->ultima, null);
            }
        }

        $nombres = User::whereIn('id', collect($ultimas)->pluck('user_id')->filter()->unique())->pluck('name', 'id');

        return array_map(fn(?array $u) => $u === null ? null : [
            'fecha' => $u['fecha'],
            'quien' => $nombres[$u['user_id']] ?? null,
        ], $ultimas);
    }
}
