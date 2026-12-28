<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Una matriz a cargo de una persona. Está hecha cuando la matriz está validada: ver Tareas. */
class Tarea extends Model
{
    protected $fillable = ['zona_id', 'matriz', 'user_id', 'vence_el', 'nota'];

    protected $casts = ['vence_el' => 'date'];

    /** El día de hoy donde se usa la aplicación, no el del servidor. */
    public static function hoy(): Carbon
    {
        return Carbon::parse(now(config('turismo.zona_horaria'))->toDateString());
    }

    /** Negativo si ya pasó, null si no tiene fecha. */
    public function diasQueQuedan(): ?int
    {
        return $this->vence_el === null ? null : (int) self::hoy()->diffInDays($this->vence_el);
    }

    public function atrasada(): bool
    {
        return $this->vence_el !== null && $this->diasQueQuedan() < 0;
    }

    public function plazo(): string
    {
        $dias = $this->diasQueQuedan();

        return match (true) {
            $dias === null => 'Sin fecha',
            $dias === -1   => 'Atrasada 1 día',
            $dias < 0      => 'Atrasada ' . -$dias . ' días',
            $dias === 0    => 'Para hoy',
            $dias === 1    => 'Para mañana',
            default        => "Para el {$this->vence_el->format('d/m/Y')}",
        };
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
