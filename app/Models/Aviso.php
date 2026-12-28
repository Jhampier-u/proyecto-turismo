<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Aviso extends Model
{
    public const UPDATED_AT = null;

    /** Los que además van por correo: cómo se nombran en «Mi cuenta» y a quién le llegan. */
    public const CON_CORREO = [
        'zona'       => ['texto' => 'Me asignan o me retiran una zona', 'roles' => [User::ROL_JEFE, User::ROL_EQUIPO]],
        'tarea'      => ['texto' => 'Me asignan una tarea', 'roles' => [User::ROL_EQUIPO]],
        'validacion' => ['texto' => 'Me piden validar una matriz', 'roles' => [User::ROL_JEFE]],
        'respuesta'  => ['texto' => 'Validan o devuelven una matriz que pedí', 'roles' => [User::ROL_EQUIPO]],
        'licencia'   => ['texto' => 'Una licencia está por vencer', 'roles' => [User::ROL_ADMIN, User::ROL_SUPERADMIN]],
        'curso'      => ['texto' => 'Novedades de mis cursos', 'roles' => [User::ROL_ADMIN, User::ROL_JEFE, User::ROL_EQUIPO]],
        'tutoria'    => ['texto' => 'Tutorías', 'roles' => [User::ROL_ADMIN, User::ROL_JEFE, User::ROL_EQUIPO, User::ROL_SUPERADMIN]],
    ];

    protected $fillable = ['user_id', 'tipo', 'texto', 'detalle', 'ruta', 'leido_at'];

    protected $casts = ['leido_at' => 'datetime'];

    /** @return array<string, string> tipo => texto */
    public static function preferenciasDe(User $user): array
    {
        return array_map(
            fn (array $tipo) => $tipo['texto'],
            array_filter(self::CON_CORREO, fn (array $tipo) => in_array($user->role_id, $tipo['roles'], true))
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
