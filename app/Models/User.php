<?php

namespace App\Models;

use App\Models\Concerns\DeOrganizacion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\Rule;

class User extends Authenticatable
{
    use DeOrganizacion, HasFactory, Notifiable;

    // role_id y organizacion_id quedan deliberadamente fuera: son campos de privilegio y no
    // deben poder asignarse en masa. Los establece el controlador.
    protected $fillable = [
        'name', 'email', 'password', 'telefono', 'usuario', 'cargo',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'telefono' => 'encrypted',
            'terminos_at' => 'datetime',
            'sin_correo' => 'array',
            // Sin este cast, un driver que devuelva la columna como string
            // haría fallar las comparaciones estrictas.
            'role_id' => 'integer',
            'organizacion_id' => 'integer',
        ];
    }

    public const ROL_ADMIN  = 1;
    public const ROL_JEFE   = 2;
    public const ROL_EQUIPO = 3;
    /** Nuestro equipo: lleva los clientes, no pertenece a ninguno. */
    public const ROL_SUPERADMIN = 4;

    /** Nuestro equipo siempre; la gente de un cliente, cuando su licencia ya venció del todo. */
    public function soloMira(): bool
    {
        return $this->esSuperadmin() || $this->organizacion?->licencia?->soloLectura() === true;
    }

    public const MENSAJES = [
        'usuario.regex'     => 'Usa de 3 a 30 letras sin tildes, números, puntos o guiones.',
        'usuario.unique'    => 'Ese usuario ya está ocupado. Prueba con otro.',
        'terminos.accepted' => 'Para seguir tienes que aceptar los términos y la privacidad.',
    ];

    /** Lo que cada persona escribe de sí misma, al registrarse y en «Mi cuenta». */
    public static function reglasDeDatos(?User $user = null): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            // Sin arroba: así nunca se confunde con el correo de otra persona.
            'usuario'  => ['required', 'string', 'regex:/^[a-z0-9._-]{3,30}$/', Rule::unique('users')->ignore($user)],
            'telefono' => ['nullable', 'string', 'max:20'],
            'cargo'    => ['nullable', 'string', 'max:100'],
        ];
    }

    public static function normalizarUsuario(mixed $usuario): mixed
    {
        return is_string($usuario) ? mb_strtolower(trim($usuario)) : $usuario;
    }

    public function datosCompletos(): bool
    {
        return $this->usuario !== null && $this->terminos_at !== null;
    }

    /** Las de su nombre, para cuando no hay foto. */
    public function iniciales(): string
    {
        $palabras = preg_split('/\s+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY);

        return mb_strtoupper(implode('', array_map(fn (string $p) => mb_substr($p, 0, 1), array_slice($palabras, 0, 2))));
    }

    public function esSuperadmin(): bool
    {
        return $this->role_id === self::ROL_SUPERADMIN;
    }

    public function esAdmin(): bool
    {
        return $this->role_id === self::ROL_ADMIN;
    }

    public function esJefe(): bool
    {
        return $this->role_id === self::ROL_JEFE;
    }

    public function esEquipo(): bool
    {
        return $this->role_id === self::ROL_EQUIPO;
    }

    public function tieneRolOperativo(): bool
    {
        return in_array($this->role_id, [self::ROL_ADMIN, self::ROL_JEFE, self::ROL_EQUIPO], true);
    }

    // Relaciones
    public function role() {
        return $this->belongsTo(Role::class);
    }

    public function avisos() {
        return $this->hasMany(Aviso::class);
    }

    public function tareas() {
        return $this->hasMany(Tarea::class);
    }

    public function zonasComoJefe() {
        return $this->hasMany(Zona::class, 'jefe_user_id');
    }

    public function zonasComoEquipo() {
        return $this->belongsToMany(Zona::class, 'zona_equipo', 'user_id', 'zona_id')
                    ->withPivot('asignado_at');
    }
}