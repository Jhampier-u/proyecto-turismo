<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventarioImagen extends Model
{
    protected $table = 'inventario_imagenes';
    public $timestamps = false;

    /** Añadir o quitar una foto es editar su recurso: lo lee UltimaEdicion. */
    protected $touches = ['inventario'];

    protected $fillable = ['inventario_id', 'ruta_archivo', 'descripcion'];

    public function inventario() {
        return $this->belongsTo(Inventario::class);
    }
}