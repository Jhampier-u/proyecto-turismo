<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Models\Aviso;
use Illuminate\Http\Request;

class AvisoController extends Controller
{
    public function index(Request $request)
    {
        return view('avisos.index', [
            'avisos' => $request->user()->avisos()->latest('id')->paginate(20),
        ]);
    }

    public function abrir(Request $request, Aviso $aviso)
    {
        abort_unless($aviso->user_id === $request->user()->id, 404);

        if ($aviso->leido_at === null) {
            $aviso->update(['leido_at' => now()]);
        }

        return $aviso->ruta === null ? redirect()->route('avisos.index') : redirect($aviso->ruta);
    }

    public function leerTodos(Request $request)
    {
        $request->user()->avisos()->whereNull('leido_at')->update(['leido_at' => now()]);

        return back();
    }

    public function preferencias(Request $request)
    {
        $user    = $request->user();
        $quiere  = (array) $request->input('correo', []);
        $user->forceFill(['sin_correo' => array_values(array_diff(array_keys(Aviso::preferenciasDe($user)), $quiere))])->save();

        return back()->with('success', 'Preferencias guardadas.');
    }
}
