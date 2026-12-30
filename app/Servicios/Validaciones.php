<?php

namespace App\Servicios;

use App\Models\SolicitudValidacion;
use App\Models\User;
use App\Models\VocacionTuristicaTerritorio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class Validaciones
{
    /** @return string|null por qué no se pudo pedir */
    public static function pedir(Matriz $matriz, User $quien, ?string $mensaje): ?string
    {
        if ($matriz->validada()) {
            return 'Esta matriz ya está validada.';
        }
        if (! $matriz->completa()) {
            return 'Completa la matriz antes de pedir que la validen.';
        }
        if ($matriz->zona->jefe === null) {
            return 'Esta zona todavía no tiene quien la dirija.';
        }

        // La columna única decide si dos personas la piden a la vez.
        $solicitud = SolicitudValidacion::createOrFirst(['clave_abierta' => $matriz->claveAbierta()], [
            'zona_id' => $matriz->zona->id, 'matriz' => $matriz->clave,
            'evaluacion_producto_id' => $matriz->evaluacion?->id,
            'user_id' => $quien->id, 'mensaje' => $mensaje, 'contenido' => Contenido::de($matriz),
        ]);

        if (! $solicitud->wasRecentlyCreated) {
            return 'La validación ya estaba pedida.';
        }

        Actividades::deMatriz($matriz, 'pedida');
        Avisos::dar([$matriz->zona->jefe], 'validacion',
            "{$quien->name} pide que valides {$matriz->nombre()}, en {$matriz->zona->nombre}.", $matriz->url(false), $mensaje, agrupar: true);

        return null;
    }

    /**
     * @param  string|null $vista la huella de lo que tenía delante quien valida
     * @return string|null por qué no se pudo validar
     */
    public static function validar(SolicitudValidacion $solicitud, User $jefe, ?string $vista = null): ?string
    {
        return SinPisar::enTurno($solicitud->zona_id, function () use ($solicitud, $jefe, $vista) {
            if (! SolicitudValidacion::whereKey($solicitud->id)->abiertas()->lockForUpdate()->exists()) {
                return 'Esa solicitud ya estaba resuelta.';
            }

            $matriz = $solicitud->deLaMatriz();
            if (! $matriz->completa()) {
                return 'A la matriz le faltan respuestas: no se puede validar.';
            }

            // Sin huella, lo último que se sabe que vio es lo que le pidieron.
            $vista ??= $solicitud->contenido === null ? null : Contenido::huella($solicitud->contenido);
            if ($vista !== null && $vista !== Contenido::huella(Contenido::de($matriz))) {
                return 'La matriz cambió mientras la mirabas. Revísala y vuelve a validar.';
            }

            $registro = $matriz->registro() ?? new (\App\Matrices\Registro::ENTRADAS[$matriz->clave]['modelo'])(['zona_id' => $matriz->zona->id]);
            // Guardar cierra la solicitud: ver alGuardar().
            $registro->fill(['estado' => 'confirmado', 'user_id' => $jefe->id])->save();

            if (in_array($matriz->clave, ['fit', 'fet'], true)) {
                VocacionTuristicaTerritorio::registrar($matriz->zona->id, $jefe->id);
            }

            return null;
        });
    }

    public static function devolver(SolicitudValidacion $solicitud, User $jefe, string $comentario): bool
    {
        if (! self::cerrar($solicitud, 'devuelta', $jefe, $comentario)) {
            return false;
        }

        $matriz = $solicitud->deLaMatriz();
        Actividades::deMatriz($matriz, 'devuelta');
        Avisos::dar([$solicitud->user], 'respuesta',
            "{$jefe->name} devolvió {$matriz->nombre()}, en {$matriz->zona->nombre}.", $matriz->url(false), $comentario);

        return true;
    }

    /** Marcarla es comprobarla: dos respuestas a la vez no avisan dos veces. */
    public static function cerrar(SolicitudValidacion $solicitud, string $estado, ?User $quien, ?string $comentario = null): bool
    {
        return SolicitudValidacion::whereKey($solicitud->id)->abiertas()->update([
            'estado' => $estado, 'clave_abierta' => null,
            'resuelta_por_user_id' => $quien?->id, 'comentario' => $comentario,
        ]) === 1;
    }

    /**
     * Se llama al guardar cualquier matriz, venga de la pantalla que venga: así
     * validar desde el formulario también responde a quien lo pidió.
     */
    public static function alGuardar(Model $registro): void
    {
        if (! in_array('confirmado', [$registro->getOriginal('estado'), $registro->estado], true)) {
            return;
        }

        $matriz = Matriz::deRegistro($registro);
        $quien  = Auth::user();

        if ($matriz === null) {
            return;
        }

        if ($registro->estado === 'confirmado') {
            $solicitud = $matriz->solicitudes()->abiertas()->first();

            if ($solicitud !== null && self::cerrar($solicitud, 'validada', $quien)) {
                Avisos::dar([$solicitud->user], 'respuesta',
                    ($quien?->name ?? 'El Jefe de Zona') . " validó {$matriz->nombre()}, en {$matriz->zona->nombre}.", $matriz->url(false), agrupar: true);
            }

            return;
        }

        Avisos::dar($matriz->zona->equipo, 'reabierta',
            ($quien?->name ?? 'El Jefe de Zona') . " reabrió {$matriz->nombre()}, en {$matriz->zona->nombre}. Ya se puede editar.", $matriz->url(false));
    }
}
