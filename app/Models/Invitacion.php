<?php

namespace App\Models;

use App\Mail\Mensaje;
use App\Models\Concerns\DeOrganizacion;
use App\Servicios\Correo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Invitacion extends Model
{
    use DeOrganizacion;

    public const HORAS = 72;

    protected $table = 'invitaciones';

    protected $fillable = ['organizacion_id', 'role_id', 'zona_id', 'invitada_por_user_id', 'email'];

    protected $casts = [
        'role_id' => 'integer', 'enviada' => 'boolean',
        'expira_at' => 'datetime', 'aceptada_at' => 'datetime', 'anulada_at' => 'datetime',
    ];

    public function role() { return $this->belongsTo(Role::class); }
    public function zona() { return $this->belongsTo(Zona::class); }
    public function invitadaPor() { return $this->belongsTo(User::class, 'invitada_por_user_id'); }

    /** Las que siguen esperando respuesta, también las caducadas: se pueden reenviar. */
    public function scopePendientes(Builder $consulta): void
    {
        $consulta->whereNull('aceptada_at')->whereNull('anulada_at')->latest('id');
    }

    public function caducada(): bool
    {
        return $this->expira_at->isPast();
    }

    /** Quien abre el enlace no ha entrado todavía, o ha entrado como otra persona. */
    public static function vigente(string $token): ?self
    {
        $invitacion = self::withoutGlobalScopes()->where('huella', hash('sha256', $token))
            ->whereNull('aceptada_at')->whereNull('anulada_at')->where('expira_at', '>', now())->first();

        return $invitacion?->organizacion->activa ? $invitacion : null;
    }

    public function enlaceNuevo(): string
    {
        $token = Str::random(64);

        $this->huella    = hash('sha256', $token);
        $this->expira_at = now()->addHours(self::HORAS);
        $this->enviada   = false;
        $this->save();

        return route('invitacion.ver', $token);
    }

    /** El enlace, solo si no se pudo mandar por correo: quien invita lo hará llegar. */
    public function enviar(): ?string
    {
        $enlace = $this->enlaceNuevo();
        $lineas = ["{$this->organizacion->nombre} te invita a entrar como " . mb_strtolower($this->role->etiqueta()) . '.'];

        if ($this->zona) {
            $lineas[] = "Trabajarás en la zona «{$this->zona->nombre}».";
        }

        $lineas[] = 'El enlace sirve una sola vez y caduca en ' . self::HORAS . ' horas. Si no esperabas este correo, no hagas nada.';

        $this->enviada = Correo::enviar($this->email, new Mensaje('Tienes una invitación', $lineas, 'Crear mi cuenta', $enlace));
        $this->save();

        return $this->enviada ? null : $enlace;
    }
}
