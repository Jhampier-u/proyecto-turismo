<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** El permiso temporal con el que un cliente deja a nuestro equipo ver sus zonas. */
class AccesoSoporte extends Model
{
    public const HORAS = 24;

    protected $table = 'accesos_soporte';

    protected $fillable = ['abierto_por_user_id', 'hasta', 'cerrado_at'];

    protected $casts = ['hasta' => 'datetime', 'cerrado_at' => 'datetime'];

    public function abiertoPor()
    {
        return $this->belongsTo(User::class, 'abierto_por_user_id');
    }

    public function zonasVistas()
    {
        return $this->belongsToMany(Zona::class, 'visitas_soporte')->withTimestamps();
    }

    public function anotarVisita(User $quien, Zona $zona): void
    {
        $this->zonasVistas()->newPivotStatement()->insertOrIgnore([
            'acceso_soporte_id' => $this->id, 'user_id' => $quien->id, 'zona_id' => $zona->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
