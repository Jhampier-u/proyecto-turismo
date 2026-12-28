<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Servicios\Acceso;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Contraseña correcta en un navegador nuevo: falta el código para entrar. */
class CodigoController extends Controller
{
    private function pendiente(Request $request): ?User
    {
        $acceso = $request->session()->get('acceso');

        return $acceso !== null && $acceso['hasta'] > now()->timestamp ? User::find($acceso['user_id']) : null;
    }

    public function create(Request $request)
    {
        $user = $this->pendiente($request);

        return $user ? view('auth.codigo', ['user' => $user]) : redirect()->route('login');
    }

    public function store(Request $request)
    {
        $user = $this->pendiente($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        $codigo = $request->validate(['codigo' => ['required', 'string', 'max:20']])['codigo'];

        if (! Acceso::codigoValido($user, $codigo)) {
            throw ValidationException::withMessages(['codigo' => 'Ese código no es correcto o ya caducó.']);
        }

        Acceso::entrar($request, $user, (bool) $request->session()->get('acceso.recordar'));
        Acceso::recordarNavegador($request, $user);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function reenviar(Request $request)
    {
        $user = $this->pendiente($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        return back()->with(Acceso::enviarCodigo($user)
            ? ['status' => 'Te enviamos un código nuevo. El anterior ya no sirve.']
            : ['error' => Acceso::SIN_CORREO]);
    }
}
