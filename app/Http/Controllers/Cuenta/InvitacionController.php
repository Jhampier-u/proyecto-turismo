<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Models\Invitacion;
use App\Models\Organizacion;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\Acceso;
use App\Servicios\Invitaciones;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvitacionController extends Controller
{
    private const CORREO = ['required', 'email', 'max:255'];

    // ── Invitar ──────────────────────────────────────────────────────────────

    public function administrador(Request $request, Organizacion $cliente)
    {
        $datos = $request->validate(['email' => self::CORREO]);

        return back()->with(Invitaciones::invitar($cliente, User::ROL_ADMIN, $datos['email'], Auth::user()));
    }

    public function jefe(Request $request)
    {
        $datos = $request->validate([
            'email'   => self::CORREO,
            // Rule::exists consulta la tabla, no el modelo: la organización se filtra aquí.
            'zona_id' => ['nullable', Rule::exists('zonas', 'id')
                ->where('organizacion_id', Auth::user()->organizacion_id)->whereNull('jefe_user_id')],
        ], ['zona_id.exists' => 'Elige una zona sin jefe.']);

        $zona = isset($datos['zona_id']) ? Zona::find($datos['zona_id']) : null;

        return back()->with(Invitaciones::invitar(Auth::user()->organizacion, User::ROL_JEFE, $datos['email'], Auth::user(), $zona));
    }

    public function equipo(Request $request, Zona $zona)
    {
        abort_unless(Auth::user()->esJefe() && $zona->jefe_user_id === Auth::id(), 403, 'Solo el jefe de la zona elige su equipo.');

        // Hay un formulario por zona en la misma página: cada uno con sus errores.
        $bolsa = "invitar{$zona->id}";
        $datos = $request->validateWithBag($bolsa, ['email' => self::CORREO]);

        try {
            return back()->with(Invitaciones::invitar($zona->organizacion, User::ROL_EQUIPO, $datos['email'], Auth::user(), $zona));
        } catch (ValidationException $e) {
            throw $e->errorBag($bolsa);
        }
    }

    public function reenviar(Invitacion $invitacion)
    {
        $this->autorizar($invitacion);

        try {
            return back()->with(Invitaciones::mandar($invitacion, Auth::user()));
        } catch (ValidationException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function anular(Invitacion $invitacion)
    {
        $this->autorizar($invitacion);

        $invitacion->forceFill(['anulada_at' => now()])->save();
        Bitacora::anotar($invitacion->organizacion_id, Auth::user(), "Anuló la invitación de {$invitacion->email}");

        return back()->with('success', "La invitación de {$invitacion->email} ya no sirve.");
    }

    private function autorizar(Invitacion $invitacion): void
    {
        $user = Auth::user();

        abort_unless(match (true) {
            $user->esSuperadmin() => $invitacion->role_id === User::ROL_ADMIN,
            $user->esAdmin()      => $invitacion->role_id !== User::ROL_ADMIN,
            $user->esJefe()       => $invitacion->role_id === User::ROL_EQUIPO && $invitacion->zona?->jefe_user_id === $user->id,
            default               => false,
        }, 403);
        abort_if($invitacion->aceptada_at || $invitacion->anulada_at, 404);
    }

    // ── Aceptar ──────────────────────────────────────────────────────────────

    public function ver(string $token)
    {
        $invitacion = Invitacion::vigente($token);

        if ($invitacion === null) {
            return response()->view('invitaciones.no-sirve', [], 410);
        }

        return view('invitaciones.aceptar', compact('invitacion', 'token'));
    }

    public function aceptar(Request $request, string $token)
    {
        $invitacion = Invitacion::vigente($token);

        if ($invitacion === null) {
            return response()->view('invitaciones.no-sirve', [], 410);
        }
        if (Auth::check()) {
            return redirect()->route('invitacion.ver', $token);
        }
        if (User::whereRaw('lower(email) = ?', [$invitacion->email])->exists()) {
            return redirect()->route('login')->with('status', 'Ya tienes una cuenta con este correo. Inicia sesión.');
        }

        $request->merge(['usuario' => User::normalizarUsuario($request->input('usuario'))]);
        $datos = $request->validate(User::reglasDeDatos() + [
            'password' => ['required', 'confirmed', 'min:8', 'max:72'],
            'terminos' => ['accepted'],
        ], User::MENSAJES);

        $user = Invitaciones::aceptar($invitacion, Arr::except($datos, 'terminos'));

        if ($user === null) {
            return response()->view('invitaciones.no-sirve', [], 410);
        }

        Acceso::entrar($request, $user);
        Acceso::recordarNavegador($request, $user);

        return redirect()->route('dashboard')->with('success', 'Tu cuenta ya está lista.');
    }
}
