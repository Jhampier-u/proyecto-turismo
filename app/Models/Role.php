<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public $timestamps = false;
    protected $fillable = ['nombre', 'descripcion'];

    public function users() {
        return $this->hasMany(User::class);
    }

    /** Cómo se llama el rol en pantalla; `nombre` es el código interno. */
    public function etiqueta(): string
    {
        return match ($this->nombre) {
            'superadmin' => 'Superadministrador',
            'admin'     => 'Administrador',
            'jefe_zona' => 'Jefe de zona',
            'equipo'    => 'Equipo de campo',
            default     => $this->nombre,
        };
    }
}