<?php

namespace App\Servicios;

use App\Models\Actividad;
use App\Models\EvaluacionProducto;
use App\Models\Inventario;
use App\Models\Involucrado;
use App\Models\SitioFrecuentacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

final class Actividades
{
    /** Los que no se validan por sí mismos, pero también son trabajo: modelo => matriz. */
    public const FILAS = [
        Involucrado::class        => 'involucrados',
        SitioFrecuentacion::class => 'frecuentacion',
        Inventario::class         => 'inventario',
    ];

    /** Guardar seguido no llena la lista: es la misma edición. */
    private const HORAS_JUNTAS = 12;

    public static function alGuardar(Model $registro): void
    {
        // Guardar sin haber cambiado nada no es trabajo.
        if (! $registro->wasRecentlyCreated && ! $registro->wasChanged()) {
            return;
        }

        $antes = $registro->getOriginal('estado');
        $ahora = $registro->estado;

        self::delRegistro($registro, match (true) {
            isset(self::FILAS[$registro::class])               => 'editada',
            $ahora === 'confirmado'                            => 'validada',
            $antes === 'confirmado'                            => 'reabierta',
            default                                            => 'editada',
        });
    }

    public static function alBorrar(Model $registro): void
    {
        self::delRegistro($registro, $registro instanceof EvaluacionProducto ? 'borrada' : 'editada');
    }

    public static function deMatriz(Matriz $matriz, string $hecho): void
    {
        self::anotar($matriz->zona->id, $matriz->clave, $matriz->nombre(), $hecho);
    }

    /** @return Collection<int, Actividad> lo último en estas zonas */
    public static function recientes(iterable $zonaIds, int $cuantas = 6): Collection
    {
        return Actividad::whereIn('zona_id', $zonaIds)->with(['user', 'zona'])
            ->latest('created_at')->latest('id')->limit($cuantas)->get();
    }

    private static function delRegistro(Model $registro, string $hecho): void
    {
        $clave = self::FILAS[$registro::class] ?? null;

        if ($clave !== null) {
            self::anotar($registro->zona_id, $clave, \App\Matrices\Registro::ENTRADAS[$clave]['nombre'], $hecho);
        } elseif ($matriz = Matriz::deRegistro($registro)) {
            self::deMatriz($matriz, $hecho);
        }
    }

    private static function anotar(int $zonaId, string $clave, string $nombre, string $hecho): void
    {
        // Sin sesión es la consola: no hay a quién atribuirlo.
        if (Auth::id() === null) {
            return;
        }

        $nombre = mb_substr($nombre, 0, 255);

        if ($hecho === 'editada') {
            $ultima = Actividad::where('zona_id', $zonaId)->where('matriz', $clave)->where('nombre', $nombre)
                ->latest('created_at')->latest('id')->first();

            if ($ultima?->hecho === 'editada' && $ultima->user_id === Auth::id() && $ultima->created_at->gt(now()->subHours(self::HORAS_JUNTAS))) {
                $ultima->update(['created_at' => now()]);

                return;
            }
        }

        Actividad::create(['zona_id' => $zonaId, 'user_id' => Auth::id(), 'matriz' => $clave, 'nombre' => $nombre, 'hecho' => $hecho]);
    }
}
