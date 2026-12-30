<?php

namespace App\Models;

use App\Servicios\Contenido;
use App\Servicios\Matriz;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SolicitudValidacion extends Model
{
    protected $table = 'solicitudes_validacion';

    protected $fillable = [
        'zona_id', 'matriz', 'evaluacion_producto_id', 'user_id', 'mensaje',
        'estado', 'clave_abierta', 'resuelta_por_user_id', 'comentario', 'contenido',
    ];

    protected $attributes = ['estado' => 'abierta'];

    protected $casts = ['contenido' => 'array'];

    public function scopeAbiertas(Builder $consulta): void
    {
        $consulta->where('estado', 'abierta');
    }

    /** Las abiertas en las zonas que dirige. */
    public function scopePorResolver(Builder $consulta, User $jefe): void
    {
        $consulta->abiertas()->whereIn('zona_id', $jefe->zonasComoJefe()->select('id'));

        // Las de una matriz que ya no está en la licencia no se podrían abrir.
        if ($licencia = $jefe->organizacion?->licencia) {
            $consulta->whereIn('matriz', $licencia->matrices());
        }
    }

    public function abierta(): bool
    {
        return $this->estado === 'abierta';
    }

    public function deLaMatriz(): Matriz
    {
        return new Matriz($this->zona, $this->matriz, $this->evaluacionProducto);
    }

    /** @return list<string> lo que cambió en la matriz desde que se pidió */
    public function cambios(): array
    {
        $matriz = $this->deLaMatriz();

        return $this->contenido === null ? [] : Contenido::cambios($matriz, $this->contenido, Contenido::de($matriz));
    }

    public function zona()
    {
        return $this->belongsTo(Zona::class);
    }

    public function evaluacionProducto()
    {
        return $this->belongsTo(EvaluacionProducto::class);
    }

    /** Quien la pidió. */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function resueltaPor()
    {
        return $this->belongsTo(User::class, 'resuelta_por_user_id');
    }
}
