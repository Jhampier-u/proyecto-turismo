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

    public function licencia()
    {
        return $this->hasOne(Licencia::class);
    }

    /** Sin licencia no hay límites: es como estaban los clientes antes de que existieran. */
    public function incluye(string $clave): bool
    {
        return $this->licencia?->incluye($clave) ?? true;
    }

    public function cabeOtraZona(): bool
    {
        $max = $this->licencia?->max_zonas;

        return $max === null || $this->zonas()->count() < $max;
    }

    /** Las cuentas y las invitaciones que todavía se pueden aceptar. */
    public function plazasOcupadas(): int
    {
        return $this->usuarios()->count()
            + Invitacion::withoutGlobalScopes()->pendientes()->where('organizacion_id', $this->id)
                ->where('expira_at', '>', now())->pluck('email')->unique()->count();
    }

    public function cabeOtraPersona(): bool
    {
        $max = $this->licencia?->max_personas;

        return $max === null || $this->plazasOcupadas() < $max;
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
