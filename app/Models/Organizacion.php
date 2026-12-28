<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un cliente: el municipio, la parroquia o la institución que evalúa sus zonas. */
class Organizacion extends Model
{
    protected $table = 'organizaciones';

    protected $fillable = ['nombre', 'tipo', 'ruc', 'contacto_nombre', 'contacto_email', 'contacto_telefono'];

    protected $casts = ['activa' => 'boolean'];

    protected $attributes = ['activa' => true];

    public const TIPOS = [
        'parroquial'  => 'GAD parroquial',
        'cantonal'    => 'GAD municipal',
        'provincial'  => 'Prefectura o mancomunidad',
        'universidad' => 'Universidad',
        'consultora'  => 'Consultora',
        'otro'        => 'Otro',
    ];

    public function etiquetaTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function usuarios()
    {
        return $this->hasMany(User::class);
    }

    public function administradores()
    {
        return $this->usuarios()->where('role_id', User::ROL_ADMIN)->orderBy('name');
    }

    public function zonas()
    {
        return $this->hasMany(Zona::class);
    }

    public function accesosSoporte()
    {
        return $this->hasMany(AccesoSoporte::class);
    }

    public function soporteAbierto(): ?AccesoSoporte
    {
        return $this->accesosSoporte()->whereNull('cerrado_at')->where('hasta', '>', now())->latest('id')->first();
    }
}
