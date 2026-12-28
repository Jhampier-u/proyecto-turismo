<?php

namespace App\Servicios;

use App\Models\Bitacora;
use App\Models\Invitacion;
use App\Models\Organizacion;
use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Las tres maneras de invitar acaban aquí: mismas comprobaciones para todas. */
final class Invitaciones
{
    /**
     * @return array{success: string, enlace?: string} lo que se le cuenta a quien invita
     */
    public static function invitar(Organizacion $organizacion, int $rol, string $email, User $quien, ?Zona $zona = null): array
    {
        $email  = mb_strtolower(trim($email));
        $cuenta = User::withoutGlobalScopes()->whereRaw('lower(email) = ?', [$email])->first();

        if ($cuenta !== null) {
            return self::asignar($cuenta, $organizacion, $rol, $quien, $zona);
        }

        $pendientes = Invitacion::withoutGlobalScopes()->pendientes()
            ->where('organizacion_id', $organizacion->id)->where('email', $email)->get();

        if ($otra = $pendientes->first(fn (Invitacion $i) => $i->role_id !== $rol && ! $i->caducada())) {
            self::error('Ese correo ya tiene una invitación como ' . mb_strtolower($otra->role->etiqueta()) . '.');
        }

        $invitacion = $pendientes->first(fn (Invitacion $i) => $i->role_id === $rol && $i->zona_id === $zona?->id)
            ?? new Invitacion(['organizacion_id' => $organizacion->id, 'role_id' => $rol, 'zona_id' => $zona?->id, 'email' => $email]);
        $invitacion->invitada_por_user_id = $quien->id;

        return self::mandar($invitacion, $quien);
    }

    public static function mandar(Invitacion $invitacion, User $quien): array
    {
        // Quien ya tiene una vigente ya ocupa su plaza.
        $yaCuenta = Invitacion::withoutGlobalScopes()->pendientes()->where('organizacion_id', $invitacion->organizacion_id)
            ->where('email', $invitacion->email)->where('expira_at', '>', now())->exists();

        if (! $yaCuenta && ! $invitacion->organizacion->cabeOtraPersona()) {
            self::error("La licencia es para {$invitacion->organizacion->licencia->max_personas} personas y no queda sitio, contando las invitaciones pendientes.");
        }

        $enlace = $invitacion->enviar();
        Bitacora::anotar($invitacion->organizacion_id, $quien, "Invitó a {$invitacion->email} como " . mb_strtolower($invitacion->role->etiqueta()));

        return $enlace === null
            ? ['success' => "Invitación enviada a {$invitacion->email}."]
            : ['success' => "Invitación creada para {$invitacion->email}.", 'enlace' => $enlace];
    }

    /** Quien ya tiene cuenta no necesita otra: entra en la zona sin más. */
    private static function asignar(User $cuenta, Organizacion $organizacion, int $rol, User $quien, ?Zona $zona): array
    {
        // Sin decir de quién es: sería contar quién trabaja para otro cliente.
        if ($cuenta->organizacion_id !== $organizacion->id) {
            self::error('Ese correo no se puede usar aquí. Prueba con otro.');
        }
        if ($cuenta->role_id !== $rol) {
            self::error('Ya tiene una cuenta como ' . mb_strtolower(Role::find($cuenta->role_id)?->etiqueta() ?? 'otro rol') . '.');
        }
        if ($zona === null) {
            self::error('Ya tiene una cuenta.');
        }

        self::darZona($cuenta, $zona);
        Avisos::zona($cuenta, $zona, true);
        Bitacora::anotar($organizacion->id, $quien, "Asignó a {$cuenta->name} a la zona {$zona->nombre}");

        return ['success' => "{$cuenta->name} ya tenía cuenta y ahora está en {$zona->nombre}."];
    }

    /** @return User|null null si otra petición la usó antes */
    public static function aceptar(Invitacion $invitacion, array $datos): ?User
    {
        return DB::transaction(function () use ($invitacion, $datos) {
            // Marcarla es comprobarla: dos envíos a la vez no crean dos cuentas.
            $mia = Invitacion::withoutGlobalScopes()->whereKey($invitacion->id)
                ->whereNull('aceptada_at')->whereNull('anulada_at')->update(['aceptada_at' => now()]);

            if ($mia === 0) {
                return null;
            }

            $user = new User($datos);
            $user->email             = $invitacion->email;
            $user->role_id           = $invitacion->role_id;
            $user->organizacion_id   = $invitacion->organizacion_id;
            $user->terminos_at       = now();
            // Si el enlace llegó por otra vía, el correo sigue sin comprobar.
            $user->email_verified_at = $invitacion->enviada ? now() : null;
            $user->save();

            // A la misma persona se la pudo invitar a varias zonas.
            $otras = Invitacion::withoutGlobalScopes()->pendientes()->where('email', $invitacion->email)
                ->where('organizacion_id', $invitacion->organizacion_id)->where('role_id', $invitacion->role_id)->get();

            foreach ($otras->push($invitacion) as $una) {
                if ($una->zona) {
                    self::darZona($user, $una->zona);
                }
                $una->forceFill(['aceptada_at' => now()])->save();
            }

            Bitacora::anotar($user->organizacion_id, $user, 'Creó su cuenta desde una invitación');

            $quienInvito = User::withoutGlobalScopes()->find($invitacion->invitada_por_user_id);
            Avisos::dar([$quienInvito], 'invitacion', "{$user->name} aceptó tu invitación.", match (true) {
                $quienInvito?->esJefe()  => route('mi-equipo.index', absolute: false),
                $quienInvito?->esAdmin() => route('admin.users.index', absolute: false),
                default                  => route('plataforma.clientes.show', $user->organizacion_id, false),
            });

            return $user;
        });
    }

    private static function darZona(User $user, Zona $zona): void
    {
        if ($user->esJefe()) {
            // Solo si sigue libre: pudo asignarse a otra persona mientras tanto.
            Zona::whereKey($zona->id)->whereNull('jefe_user_id')->update(['jefe_user_id' => $user->id]);
        } elseif ($user->esEquipo()) {
            $zona->equipo()->syncWithoutDetaching([$user->id => ['asignado_at' => now()]]);
        }
    }

    private static function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['email' => $mensaje]);
    }
}
