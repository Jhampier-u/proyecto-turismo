<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un navegador que ya pasó el código: no se le vuelve a pedir hasta que caduque. */
class Navegador extends Model
{
    public const DIAS = 30;

    protected $table = 'navegadores';

    protected $fillable = ['user_id', 'huella', 'nombre', 'expira_at'];

    protected $casts = ['expira_at' => 'datetime'];
}
