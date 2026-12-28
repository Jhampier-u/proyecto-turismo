<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Models\Invitacion;
use App\Models\Tarea;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\Avisos;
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
            'invitaciones' => Invitacion::pendientes()->where('role_id', User::ROL_EQUIPO)->get()->groupBy('zona_id'),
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

        $persona = User::find($datos['user_id']);
        $nombre  = $persona->name;

        if ($zona->equipo()->syncWithoutDetaching([$persona->id => ['asignado_at' => now()]])['attached']) {
            Avisos::zona($persona, $zona, true);
        }
        Bitacora::anotar($zona->organizacion_id, Auth::user(), "Asignó a {$nombre} a la zona {$zona->nombre}");

        return back()->with('success', "{$nombre} se une al equipo de {$zona->nombre}.");
    }

    public function destroy(Zona $zona, User $user)
    {
        if ($this->zonaPropia($zona)->equipo()->detach($user->id)) {
            Tarea::where('zona_id', $zona->id)->where('user_id', $user->id)->delete();
            Avisos::zona($user, $zona, false);
        }
        Bitacora::anotar($zona->organizacion_id, Auth::user(), "Retiró a {$user->name} de la zona {$zona->nombre}");

        return back()->with('success', "{$user->name} ya no está en el equipo de {$zona->nombre}.");
    }
}
