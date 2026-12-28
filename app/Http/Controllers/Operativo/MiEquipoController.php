<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Quién trabaja en cada zona lo decide su jefe, y solo en las suyas. */
class MiEquipoController extends Controller
{
    private function zonaPropia(Zona $zona): Zona
    {
        abort_unless(Auth::user()->esJefe() && $zona->jefe_user_id === Auth::id(), 403, 'Solo el jefe de la zona elige su equipo.');

        return $zona;
    }

    public function index()
    {
        abort_unless(Auth::user()->esJefe(), 403, 'Solo un jefe de zona tiene equipo.');

        return view('equipo.index', [
            'zonas'    => Auth::user()->zonasComoJefe()->with(['equipo' => fn ($q) => $q->orderBy('name')])->orderBy('nombre')->get(),
            'personas' => User::where('role_id', User::ROL_EQUIPO)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Zona $zona)
    {
        $this->zonaPropia($zona);

        // Rule::exists consulta la tabla, no el modelo: la organización se filtra aquí.
        $datos = $request->validateWithBag("zona{$zona->id}", [
            'user_id' => ['required', Rule::exists('users', 'id')
                ->where('role_id', User::ROL_EQUIPO)->where('organizacion_id', $zona->organizacion_id)],
        ], ['user_id.*' => 'Elige a una persona del equipo de campo.']);

        $zona->equipo()->syncWithoutDetaching([$datos['user_id'] => ['asignado_at' => now()]]);

        return back()->with('success', User::find($datos['user_id'])->name . " se une al equipo de {$zona->nombre}.");
    }

    public function destroy(Zona $zona, User $user)
    {
        $this->zonaPropia($zona)->equipo()->detach($user->id);

        return back()->with('success', "{$user->name} ya no está en el equipo de {$zona->nombre}.");
    }
}
