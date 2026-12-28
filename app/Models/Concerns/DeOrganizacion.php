<?php

namespace App\Models\Concerns;

use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Cada cliente ve solo lo suyo.
 *
 * El filtro vive aquí y no en cada consulta: olvidarlo en una enseñaría los
 * datos de otro. Lo que no pasa por los modelos (Rule::exists, DB::table) no
 * lo lleva y tiene que filtrar a mano.
 */
trait DeOrganizacion
{
    public static function bootDeOrganizacion(): void
    {
        static::addGlobalScope('organizacion', function (Builder $consulta) {
            $usuario = self::quienConsulta();

            // Sin sesión (consola, inicio de sesión) no hay a quién limitar.
            if ($usuario !== null && ! $usuario->esSuperadmin()) {
                $consulta->where($consulta->qualifyColumn('organizacion_id'), $usuario->organizacion_id);
            }
        });

        static::creating(function ($modelo) {
            $modelo->organizacion_id ??= self::quienConsulta()?->organizacion_id;
        });
    }

    /**
     * Cargar al usuario de la sesión es también una consulta de User: mientras
     * no esté cargado, preguntar por él aquí entraría en bucle.
     */
    private static function quienConsulta(): ?User
    {
        return static::class === User::class && ! Auth::hasUser() ? null : Auth::user();
    }

    public function organizacion()
    {
        return $this->belongsTo(Organizacion::class);
    }
}
