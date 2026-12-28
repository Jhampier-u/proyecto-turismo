<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Models\Licencia;
use App\Models\Organizacion;
use App\Models\Tarea;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LicenciaController extends Controller
{
    public function edit(Organizacion $cliente)
    {
        return view('plataforma.clientes.licencia', [
            'cliente'      => $cliente,
            // Lo habitual es un año con el Diagnóstico entero.
            'licencia'     => $cliente->licencia ?? new Licencia([
                'herramientas' => array_values(array_diff(array_keys(Licencia::herramientasDisponibles()), [Licencia::PRODUCTO, Licencia::DOCUMENTACION])),
                'inicio'       => Tarea::hoy(),
                'fin'          => Tarea::hoy()->addYear()->subDay(),
            ]),
            'herramientas' => Licencia::herramientasDisponibles(),
            'zonas'        => $cliente->zonas()->count(),
            'personas'     => $cliente->plazasOcupadas(),
        ]);
    }

    public function update(Request $request, Organizacion $cliente)
    {
        $datos = $request->validate([
            'plan'           => ['nullable', 'string', 'max:60'],
            'herramientas'   => ['required', 'array', function (string $campo, mixed $valor, \Closure $falla) {
                if (is_array($valor) && in_array($valor, [[Licencia::DOCUMENTACION]], true)) {
                    $falla('El manual acompaña a una herramienta: marca al menos una.');
                }
            }],
            'herramientas.*' => ['string', 'distinct', Rule::in(array_keys(Licencia::herramientasDisponibles()))],
            'max_zonas'      => ['nullable', 'integer', 'min:1', 'max:9999'],
            'max_personas'   => ['nullable', 'integer', 'min:1', 'max:9999'],
            'inicio'         => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'fin'            => ['required', 'date_format:Y-m-d', 'after_or_equal:inicio', 'before:2100-01-01'],
        ], [
            'herramientas.required' => 'Marca al menos una herramienta.',
            'fin.after_or_equal'    => 'Tiene que terminar después de empezar.',
        ]);

        $licencia = ($cliente->licencia ?? $cliente->licencia()->make())->fill($datos);

        // Con fecha nueva empieza otra cuenta atrás; quien la pone ya sabe lo que queda.
        if ($licencia->isDirty('fin')) {
            $licencia->avisada = $licencia->hito();
        }
        $licencia->save();

        $cuantas = fn (?int $n, string $uno, string $varios) => $n === null ? "{$varios} sin límite" : "{$n} " . ($n === 1 ? $uno : $varios);
        Bitacora::anotar($cliente->id, $request->user(), "Licencia hasta el {$licencia->fin->format('d/m/Y')}: " . implode(', ', [
            $cuantas(count($licencia->herramientas), 'herramienta', 'herramientas'),
            $cuantas($licencia->max_zonas, 'zona', 'zonas'),
            $cuantas($licencia->max_personas, 'persona', 'personas'),
        ]));

        return redirect()->route('plataforma.clientes.show', $cliente)->with('success', 'Licencia guardada.');
    }
}
