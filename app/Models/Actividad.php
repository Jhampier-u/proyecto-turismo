<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Quién editó, validó o reabrió cada matriz, y cuándo. */
class Actividad extends Model
{
    public const UPDATED_AT = null;

    public const VERBOS = [
        'editada'   => 'editó',
        'pedida'    => 'pidió validar',
        'validada'  => 'validó',
        'devuelta'  => 'devolvió',
        'reabierta' => 'reabrió',
        'borrada'   => 'eliminó',
    ];

    protected $table = 'actividad';

    protected $fillable = ['zona_id', 'user_id', 'matriz', 'nombre', 'hecho', 'created_at'];

    public function verbo(): string
    {
        return self::VERBOS[$this->hecho];
    }

    public function zona()
    {
        return $this->belongsTo(Zona::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
