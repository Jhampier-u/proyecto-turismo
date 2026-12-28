<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\Actividad;
use App\Models\Zona;
use Illuminate\Http\Request;

/** El admin ve la de todas sus zonas; el jefe, la de las que dirige. */
class ActividadController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->esAdmin() || $user->esJefe(), 403);

        $zonas = ($user->esAdmin() ? Zona::query() : $user->zonasComoJefe())->orderBy('nombre')->get();
        $zona  = $zonas->find($request->integer('zona'));

        return view('operativo.actividad', [
            'zonas'     => $zonas,
            'zona'      => $zona,
            'actividad' => Actividad::whereIn('zona_id', $zona ? [$zona->id] : $zonas->modelKeys())->with(['user', 'zona'])
                ->latest('created_at')->latest('id')->paginate(25)->withQueryString(),
        ]);
    }
}
