<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Mail\Mensaje;
use App\Models\Aviso;
use App\Models\Bitacora;
use App\Models\Navegador;
use App\Models\User;
use App\Servicios\Acceso;
use App\Servicios\Correo;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class CuentaController extends Controller
{
    private const CLAVE = ['required', 'current_password'];

    public function edit(Request $request)
    {
        $user = $request->user();

        return view('cuenta.edit', [
            'user'        => $user,
            'navegadores' => Navegador::where('user_id', $user->id)->where('expira_at', '>', now())->latest('updated_at')->get(),
            'respaldo'    => DB::table('codigos_respaldo')->where('user_id', $user->id)->count(),
            'conCodigo'   => (bool) config('turismo.codigo_acceso'),
            'avisosPorCorreo' => Aviso::preferenciasDe($user),
        ]);
    }

    public function update(Request $request)
    {
        $request->merge(['usuario' => User::normalizarUsuario($request->input('usuario'))]);
        $request->user()->update($request->validate(User::reglasDeDatos($request->user()), User::MENSAJES));

        return back()->with('success', 'Datos guardados.');
    }

    // ── Datos que faltan en las cuentas anteriores ───────────────────────────

    public function completar(Request $request)
    {
        return $request->user()->datosCompletos()
            ? redirect()->route('dashboard')
            : view('cuenta.completar', ['user' => $request->user()]);
    }

    public function guardarCompletar(Request $request)
    {
        $user = $request->user();
        $request->merge(['usuario' => User::normalizarUsuario($request->input('usuario'))]);
        $datos = $request->validate(User::reglasDeDatos($user) + ['terminos' => ['accepted']], User::MENSAJES);

        $user->fill(Arr::except($datos, 'terminos'));
        $user->terminos_at = now();
        $user->save();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    // ── Correo ───────────────────────────────────────────────────────────────

    public function correo(Request $request)
    {
        $user  = $request->user();
        $nuevo = mb_strtolower(trim((string) $request->input('email')));
        $request->merge(['email' => $nuevo]);
        $request->validateWithBag('correo', [
            'email'            => ['required', 'email', 'max:255'],
            'current_password' => self::CLAVE,
        ]);

        if (self::ocupado($nuevo)) {
            return back()->withInput()->withErrors(['email' => 'Ese correo no se puede usar. Prueba con otro.'], 'correo');
        }

        $user->forceFill(['email_pendiente' => $nuevo])->save();
        $enlace = URL::temporarySignedRoute('cuenta.correo.confirmar', now()->addHour(), ['huella' => self::huella($user, $nuevo)]);

        if (! Correo::enviar($nuevo, new Mensaje('Confirma tu correo nuevo', [
            'Pulsa el botón para usar este correo en tu cuenta. El enlace caduca en una hora.',
        ], 'Confirmar correo', $enlace))) {
            $user->forceFill(['email_pendiente' => null])->save();

            return back()->with('error', 'No pudimos enviar el mensaje de confirmación. Tu correo sigue siendo el mismo.');
        }

        return back()->with('success', "Abre el enlace que enviamos a {$nuevo}. Hasta entonces sigue valiendo el actual.");
    }

    public function confirmarCorreo(Request $request, string $huella)
    {
        $user     = $request->user();
        $anterior = $user->email;
        $nuevo    = $user->email_pendiente;

        if ($nuevo === null || ! hash_equals(self::huella($user, $nuevo), $huella) || self::ocupado($nuevo)) {
            return redirect()->route('profile.edit')->with('error', 'Ese enlace ya no sirve. Pide el cambio otra vez.');
        }

        $user->forceFill(['email' => $nuevo, 'email_pendiente' => null, 'email_verified_at' => now()])->save();
        Bitacora::anotar($user->organizacion_id, $user, 'Cambió su correo');
        Correo::enviar($anterior, new Mensaje('Tu correo ha cambiado', [
            'Tu cuenta usa ahora otro correo. Si no fuiste tú, avisa a quien administra tu organización.',
        ]));

        return redirect()->route('profile.edit')->with('success', 'Correo cambiado.');
    }

    private static function ocupado(string $email): bool
    {
        return User::withoutGlobalScopes()->whereRaw('lower(email) = ?', [$email])->exists();
    }

    private static function huella(User $user, string $email): string
    {
        return hash('sha256', "{$user->id}|{$email}");
    }

    // ── Sesiones y códigos ───────────────────────────────────────────────────

    public function cerrarSesiones(Request $request)
    {
        $datos = $request->validateWithBag('sesiones', ['current_password' => self::CLAVE]);

        Auth::logoutOtherDevices($datos['current_password']);
        Acceso::olvidarNavegadores($request->user());
        Acceso::recordarNavegador($request, $request->user());

        return back()->with('success', 'Las demás sesiones están cerradas.');
    }

    public function respaldo(Request $request)
    {
        abort_unless($request->user()->esAdmin() || $request->user()->esSuperadmin(), 403);
        $request->validateWithBag('respaldo', ['current_password' => self::CLAVE]);

        return back()->with('codigos', Acceso::codigosDeRespaldo($request->user()));
    }
}
