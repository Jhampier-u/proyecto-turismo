<?php

namespace App\Servicios;

use Illuminate\Database\Eloquent\Model;

/**
 * Las respuestas con las que un formulario de botones arranca en Alpine.
 *
 * Un campo sin responder se queda en null: (int) null lo volvería 0, que en
 * todas las escalas que empiezan en 0 es una puntuación de verdad y no un
 * hueco.
 *
 * Tras una validación rechazada manda lo que se envió, y solo eso. No basta
 * con old($campo, $guardado): un grupo de radios sin marcar no viaja en la
 * petición, así que una respuesta guardada que el usuario acababa de borrar
 * reaparecería sola.
 */
class RespuestasIniciales
{
    /**
     * @param  iterable<string>  $campos
     * @param  array<string>  $desactivados  Campos que tampoco viajan en la petición,
     *                                        pero por tener el control apagado y no
     *                                        por estar borrados: conservan lo guardado.
     * @return array<string, int|null>
     */
    public static function de(Model $modelo, iterable $campos, array $desactivados = []): array
    {
        $repintado = session()->hasOldInput();
        $valores   = [];

        foreach ($campos as $campo) {
            $valor = $repintado && ! in_array($campo, $desactivados, true)
                ? old($campo)
                : $modelo->$campo;

            $valores[$campo] = $valor === null || $valor === '' ? null : (int) $valor;
        }

        return $valores;
    }
}
