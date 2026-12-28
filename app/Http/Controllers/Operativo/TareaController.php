<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\Licencia;
use App\Models\Tarea;
use App\Models\Zona;
use App\Servicios\EstadoProducto;
use App\Servicios\EstadoZona;
use App\Servicios\Tareas;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** El jefe reparte las matrices de una zona entre su equipo. */
class TareaController extends Controller
{
    public function index(Request $request, $zona)
    {
        $zona = $this->propia($request, $zona);

        $filas = fn (array $grupos) => collect($grupos)->pluck('filas')->flatten()
            ->filter(fn ($fila) => isset(Tareas::matrices()[$fila->clave]) && $fila->estado !== 'no_incluida')->values();

        return view('operativo.zona.tareas', [
            'zona'    => $zona,
            'equipo'  => $zona->equipo()->orderBy('name')->get(),
            'tareas'  => Tarea::with('user')->where('zona_id', $zona->id)->get()->keyBy('matriz'),
            'modulos' => array_filter([
                'Diagnóstico' => $filas((new EstadoZona($zona, $request->user()))->grupos()),
                'Producto'    => $zona->incluye(Licencia::PRODUCTO) ? $filas((new EstadoProducto($zona, $request->user()))->grupos()) : null,
            ]),
        ]);
    }

    public function store(Request $request, $zona)
    {
        $zona  = $this->propia($request, $zona);
        $quita = $request->input('user_id') === 'nadie';

        $datos = $request->validate([
            'matrices'   => ['required', 'array'],
            'matrices.*' => ['string', 'distinct', Rule::in(array_filter(array_keys(Tareas::matrices()), $zona->incluye(...)))],
            'user_id'    => ['required', $quita ? 'string' : Rule::exists('zona_equipo', 'user_id')->where('zona_id', $zona->id)],
            'vence_el'   => ['nullable', 'date_format:Y-m-d', 'after_or_equal:' . Tarea::hoy()->toDateString()],
            'nota'       => ['nullable', 'string', 'max:500'],
        ], [
            'matrices.required'       => 'Marca al menos una matriz.',
            'user_id.*'               => 'Elige a una persona del equipo de esta zona.',
            'vence_el.after_or_equal' => 'La fecha ya pasó.',
        ]);

        if ($quita) {
            $n = Tareas::quitar($zona, $datos['matrices']);

            return back()->with('success', $n === 1 ? 'Tarea quitada.' : "{$n} tareas quitadas.");
        }

        $persona = $zona->equipo()->findOrFail($datos['user_id']);
        Tareas::asignar($zona, $datos['matrices'], $persona, $request->user(), $datos['vence_el'] ?? null, $datos['nota'] ?? null);

        $n = count($datos['matrices']);

        return back()->with('success', $n === 1 ? "Matriz asignada a {$persona->name}." : "{$n} matrices asignadas a {$persona->name}.");
    }

    private function propia(Request $request, $zona): Zona
    {
        abort_unless($request->user()->esJefe(), 403, 'Las tareas las reparte el jefe de la zona.');

        return Zona::findOrFail($zona);
    }
}
