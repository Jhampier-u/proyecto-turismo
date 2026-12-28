<?php

namespace App\Servicios;

use App\Matrices\Producto\Catalogo;
use App\Matrices\Registro;
use App\Models\EvaluacionProducto;
use App\Models\SolicitudValidacion;
use App\Models\Tarea;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

final class Tareas
{
    /** @return array<string, string> las que se pueden asignar: clave => nombre */
    public static function matrices(): array
    {
        return array_map(fn (array $e) => $e['nombre'], Registro::matrices() + Catalogo::ENTRADAS);
    }

    /**
     * Las tareas con lo que hace falta para pintarlas, primero la que antes vence.
     *
     * El estado sale de las matrices, con una consulta por cada matriz distinta y
     * no por cada tarea.
     *
     * @param  Collection<int, Tarea> $tareas con `zona` cargada
     * @return Collection<int, array{tarea: Tarea, nombre: string, estado: 'pendiente'|'pedida'|'hecha', url: string}>
     */
    public static function conEstado(Collection $tareas): Collection
    {
        // Las de una matriz que ya no está en la licencia no se podrían abrir.
        $tareas = (new EloquentCollection($tareas))->loadMissing('zona.organizacion.licencia')
            ->filter(fn (Tarea $t) => $t->zona->incluye($t->matriz));

        if ($tareas->isEmpty()) {
            return collect();
        }

        $zonas    = $tareas->pluck('zona_id')->unique();
        $producto = EvaluacionProducto::whereIn('zona_id', $zonas)->toBase()->get(['zona_id', 'matriz', 'estado']);
        $pedidas  = SolicitudValidacion::abiertas()->whereIn('zona_id', $zonas)->toBase()->get(['zona_id', 'matriz'])
            ->mapWithKeys(fn ($s) => ["{$s->zona_id}:{$s->matriz}" => true]);
        $nombres  = self::matrices();

        $estados = $tareas->pluck('matriz')->unique()->mapWithKeys(fn (string $clave) => [
            $clave => (isset(Registro::ENTRADAS[$clave])
                ? Registro::ENTRADAS[$clave]['modelo']::whereIn('zona_id', $zonas)->toBase()->get(['zona_id', 'estado'])
                : $producto->where('matriz', $clave))->groupBy('zona_id'),
        ]);

        return $tareas->map(function (Tarea $tarea) use ($estados, $pedidas, $nombres) {
            $suyos = $estados[$tarea->matriz]->get($tarea->zona_id, collect());
            $hecha = $suyos->isNotEmpty() && $suyos->every(fn ($e) => $e->estado === 'confirmado');

            return [
                'tarea'  => $tarea,
                'nombre' => $nombres[$tarea->matriz],
                'estado' => $hecha ? 'hecha' : ($pedidas->has("{$tarea->zona_id}:{$tarea->matriz}") ? 'pedida' : 'pendiente'),
                'url'    => isset(Registro::ENTRADAS[$tarea->matriz])
                    ? route(Registro::ENTRADAS[$tarea->matriz]['rutas'][$hecha ? 'ver' : 'editar'], $tarea->zona_id)
                    : route('operativo.producto.matriz.edit', [$tarea->zona_id, $tarea->matriz]),
            ];
        })->sortBy(fn (array $t) => [$t['tarea']->vence_el?->toDateString() ?? '9999', $t['nombre']])->values();
    }

    /** @param list<string> $claves */
    public static function asignar(Zona $zona, array $claves, User $persona, User $jefe, ?string $venceEl, ?string $nota): void
    {
        $anteriores = Tarea::with('user')->where('zona_id', $zona->id)->whereIn('matriz', $claves)->get();

        foreach ($claves as $clave) {
            Tarea::updateOrCreate(['zona_id' => $zona->id, 'matriz' => $clave],
                ['user_id' => $persona->id, 'vence_el' => $venceEl, 'nota' => $nota]);
        }

        self::avisarRetiradas($zona, $anteriores->where('user_id', '!=', $persona->id));

        $fecha = $venceEl === null ? '' : ', para el ' . \Illuminate\Support\Carbon::parse($venceEl)->format('d/m/Y');
        Avisos::dar([$persona], 'tarea', "{$jefe->name} te asignó " . self::cuales($claves) . " en {$zona->nombre}{$fecha}.",
            route('operativo.dashboard', absolute: false), $nota);
    }

    /** @param list<string> $claves */
    public static function quitar(Zona $zona, array $claves): int
    {
        $tareas = Tarea::with('user')->where('zona_id', $zona->id)->whereIn('matriz', $claves)->get();
        Tarea::whereKey($tareas->modelKeys())->delete();
        self::avisarRetiradas($zona, $tareas);

        return $tareas->count();
    }

    /** @param Collection<int, Tarea> $tareas */
    private static function avisarRetiradas(Zona $zona, Collection $tareas): void
    {
        foreach ($tareas->groupBy('user_id') as $suyas) {
            Avisos::dar([$suyas->first()->user], 'tarea_menos',
                'Ya no está a tu cargo: ' . self::cuales($suyas->pluck('matriz')->all()) . " en {$zona->nombre}.");
        }
    }

    /** @param list<string> $claves */
    private static function cuales(array $claves): string
    {
        return count($claves) === 1 ? self::matrices()[$claves[0]] : count($claves) . ' matrices';
    }
}
