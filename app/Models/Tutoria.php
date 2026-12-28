<?php

namespace App\Models;

use App\Models\Concerns\DeOrganizacion;
use Illuminate\Database\Eloquent\Model;

/** Una petición de ayuda a nuestro equipo. */
class Tutoria extends Model
{
    use DeOrganizacion;

    protected $fillable = ['user_id', 'tema', 'detalle', 'respuesta'];

    protected $casts = ['atendida_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
