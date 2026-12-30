<?php

namespace App\Models;

use App\Matrices\Producto\Catalogo;
use App\Matrices\Producto\Instrumento;
use App\Matrices\Producto\Resultado;
use Illuminate\Database\Eloquent\Model;

/** Una evaluación de cualquier matriz de Producto. Qué matriz es lo dice `matriz`. */
class EvaluacionProducto extends Model
{
    protected $table = 'evaluaciones_producto';

    protected $fillable = [
        'zona_id', 'user_id', 'matriz', 'nombre', 'estado', 'respuestas', 'observaciones', 'acciones_mejora',
    ];

    protected $attributes = ['estado' => 'borrador', 'nombre' => '', 'respuestas' => '[]'];

    protected function casts(): array
    {
        return ['respuestas' => 'array'];
    }

    public function zona()
    {
        return $this->belongsTo(Zona::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function instrumento(): Instrumento
    {
        return Catalogo::instrumento($this->matriz);
    }

    public function validada(): bool
    {
        return $this->exists && $this->estado === 'confirmado';
    }

    public function resultado(): ?Resultado
    {
        return $this->instrumento()->resultado($this->respuestas);
    }

    /** Lo que se escribe en su formulario. */
    public function enviable(): array
    {
        return $this->respuestas + $this->only(['nombre', 'observaciones', 'acciones_mejora']);
    }

    /** Las que admiten varias por zona se identifican por su id; las demás, por la matriz. */
    public function ruta(string $accion): string
    {
        return Catalogo::ENTRADAS[$this->matriz]['varias'] === null
            ? route("operativo.producto.matriz.{$accion}", [$this->zona_id, $this->matriz])
            : route("operativo.producto.evaluacion.{$accion}", [$this->zona_id, $this->matriz, $this->id]);
    }
}
