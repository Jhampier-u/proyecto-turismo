<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CursoSesion extends Model
{
    protected $table = 'curso_sesiones';

    protected $fillable = ['fecha', 'desde', 'hasta'];

    protected $casts = ['fecha' => 'date'];

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }

    public function asistentes()
    {
        return $this->belongsToMany(User::class, 'curso_asistencias');
    }

    public function texto(): string
    {
        return "{$this->fecha->format('d/m/Y')}, de {$this->desde} a {$this->hasta}";
    }
}
