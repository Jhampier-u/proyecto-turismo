<?php

namespace App\Servicios;

use App\Mail\Mensaje;
use App\Models\Bitacora;
use App\Models\Navegador;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** El segundo paso al entrar: recordar navegadores y comprobar códigos. */
final class Acceso
{
    private const COOKIE = 'navegador';

    public const SIN_CORREO = 'No pudimos enviarte el código. Espera unos minutos y pide otro, o usa uno de respaldo si lo tienes.';

    public const MINUTOS = 10;
    public const INTENTOS = 5;
    private const CODIGOS_POR_HORA = 6;

    public static function pideCodigo(Request $request, User $user): bool
    {
        if (! config('turismo.codigo_acceso')) {
            return false;
        }

        $token = $request->cookie(self::COOKIE);

        return ! is_string($token) || Navegador::where('user_id', $user->id)
            ->where('huella', hash('sha256', $token))->where('expira_at', '>', now())->doesntExist();
    }

    public static function entrar(Request $request, User $user, bool $recordar = false): void
    {
        Auth::login($user, $recordar);
        $request->session()->regenerate();
        $request->session()->forget('acceso');
        Bitacora::anotar($user->organizacion_id, $user, 'Entró');
    }

    public static function recordarNavegador(Request $request, User $user): void
    {
        $token = $request->cookie(self::COOKIE);
        $token = is_string($token) && strlen($token) === 60 ? $token : Str::random(60);

        Navegador::updateOrCreate(
            ['user_id' => $user->id, 'huella' => hash('sha256', $token)],
            ['nombre' => self::nombre((string) $request->userAgent()), 'expira_at' => now()->addDays(Navegador::DIAS)],
        );

        // La cookie dura más que el permiso: otra cuenta del mismo navegador la comparte.
        Cookie::queue(self::COOKIE, $token, 60 * 24 * 365);
    }

    public static function enviarCodigo(User $user): bool
    {
        $clave = "codigo:{$user->id}";

        if (RateLimiter::tooManyAttempts($clave, self::CODIGOS_POR_HORA)) {
            return false;
        }
        RateLimiter::hit($clave, 3600);

        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('codigos_acceso')->upsert([
            'user_id' => $user->id, 'huella' => self::huella($user, $codigo), 'intentos' => 0,
            'expira_at' => now()->addMinutes(self::MINUTOS),
        ], ['user_id'], ['huella', 'intentos', 'expira_at']);

        return Correo::enviar($user->email, new Mensaje('Tu código para entrar', [
            'Alguien ha puesto tu contraseña en un navegador nuevo. Si eres tú, escribe este código:',
            'Caduca en ' . self::MINUTOS . ' minutos. Si no eres tú, cambia tu contraseña.',
        ], codigo: $codigo));
    }

    public static function codigoValido(User $user, string $escrito): bool
    {
        $escrito = Str::lower(preg_replace('/[\s-]+/', '', $escrito));

        // El intento se descuenta antes de mirar: dos a la vez no cuelan uno de más.
        $quedaIntento = DB::table('codigos_acceso')->where('user_id', $user->id)
            ->where('intentos', '<', self::INTENTOS)->where('expira_at', '>', now())->increment('intentos');

        // Borrar es comprobar: el mismo código no puede servir dos veces.
        if ($quedaIntento && DB::table('codigos_acceso')->where('user_id', $user->id)
            ->where('huella', self::huella($user, $escrito))->delete()) {
            return true;
        }

        return DB::table('codigos_respaldo')->where('user_id', $user->id)
            ->where('huella', self::huella($user, $escrito))->delete() > 0;
    }

    /** @return list<string> los códigos nuevos; los anteriores dejan de servir */
    public static function codigosDeRespaldo(User $user): array
    {
        $codigos = array_map(fn () => Str::lower(Str::random(10)), range(1, 8));

        DB::transaction(function () use ($user, $codigos) {
            DB::table('codigos_respaldo')->where('user_id', $user->id)->delete();
            DB::table('codigos_respaldo')->insert(array_map(
                fn (string $codigo) => ['user_id' => $user->id, 'huella' => self::huella($user, $codigo)], $codigos
            ));
        });

        return array_map(fn (string $c) => substr($c, 0, 5) . '-' . substr($c, 5), $codigos);
    }

    public static function contrasenaCambiada(User $user): void
    {
        self::olvidarNavegadores($user);
        Bitacora::anotar($user->organizacion_id, $user, 'Cambió su contraseña');
        Correo::enviar($user->email, new Mensaje('Tu contraseña ha cambiado', [
            'Si fuiste tú, no hagas nada. Si no, recupérala desde «¿Olvidaste tu contraseña?» y avisa a quien administra tu organización.',
        ]));
    }

    public static function olvidarNavegadores(User $user): void
    {
        Navegador::where('user_id', $user->id)->delete();
    }

    /** Con la clave de la aplicación: seis cifras sin ella se adivinan en un instante. */
    private static function huella(User $user, string $codigo): string
    {
        return hash_hmac('sha256', "{$user->id}|{$codigo}", (string) config('app.key'));
    }

    private static function nombre(string $agente): string
    {
        $navegador = match (true) {
            str_contains($agente, 'Edg/')     => 'Edge',
            str_contains($agente, 'OPR/')     => 'Opera',
            str_contains($agente, 'Firefox/') => 'Firefox',
            str_contains($agente, 'Chrome/')  => 'Chrome',
            str_contains($agente, 'Safari/')  => 'Safari',
            default                           => 'Navegador',
        };
        $sistema = match (true) {
            str_contains($agente, 'Android')   => 'Android',
            str_contains($agente, 'iPhone')    => 'iPhone',
            str_contains($agente, 'iPad')      => 'iPad',
            str_contains($agente, 'Windows')   => 'Windows',
            str_contains($agente, 'Macintosh') => 'Mac',
            str_contains($agente, 'Linux')     => 'Linux',
            default                            => null,
        };

        return $sistema ? "{$navegador} en {$sistema}" : $navegador;
    }
}
