<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Matrices\Producto\Catalogo;
use App\Matrices\Producto\Formulario;
use App\Models\EvaluacionProducto;
use App\Models\Zona;
use App\Servicios\SinPisar;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * El único controlador de las matrices de Producto.
 *
 * Las reglas son las de EvaluacionZonaController: borrador a medias, todo
 * respondido para validar, solo valida el jefe, y una validada queda cerrada
 * para los demás. $evaluacionId solo llega en las que admiten varias por zona.
 */
class EvaluacionProductoController extends Controller
{
    private const CERRADA = 'Esta evaluación ya fue validada por el Jefe de Zona. No puedes editarla.';

    /** El formulario; en las que admiten varias, sin id, la lista. */
    public function edit($zonaId, string $matriz, $evaluacionId = null)
    {
        $zona = Zona::with('jefe')->findOrFail($zonaId);

        if ($evaluacionId === null && $this->varias($matriz)) {
            return view('operativo.producto.lista', [
                'zona'         => $zona,
                'matriz'       => $matriz,
                'entrada'      => Catalogo::ENTRADAS[$matriz],
                'evaluaciones' => EvaluacionProducto::with('user')->where('zona_id', $zonaId)->where('matriz', $matriz)
                    ->orderBy('nombre')->orderBy('id')->get(),
            ]);
        }

        $evaluacion = $this->buscarONueva($zona, $matriz, $evaluacionId);

        return view('operativo.producto.form', $this->datosDeVista($zona, $evaluacion));
    }

    public function resultados($zonaId, string $matriz, $evaluacionId = null)
    {
        abort_if($evaluacionId === null && $this->varias($matriz), 404);

        $zona       = Zona::findOrFail($zonaId);
        $evaluacion = $this->buscarONueva($zona, $matriz, $evaluacionId);

        return view('operativo.producto.resultados', $this->datosDeVista($zona, $evaluacion) + [
            'resultado' => $evaluacion->resultado(),
        ]);
    }

    /** Crea una evaluación con nombre, en las matrices que admiten varias. */
    public function store(Request $request, $zonaId, string $matriz)
    {
        abort_unless($this->varias($matriz), 404);

        $request->merge(['nombre' => Formulario::valor($request->input('nombre'))]);
        $datos = $request->validate(['nombre' => $this->reglasNombre($zonaId, $matriz)], [], ['nombre' => 'nombre']);

        try {
            $evaluacion = $this->guardar(new EvaluacionProducto([
                'zona_id' => $zonaId,
                'matriz'  => $matriz,
                'user_id' => Auth::id(),
                'nombre'  => $datos['nombre'],
            ]));
        } catch (UniqueConstraintViolationException) {
            // Otra petición la creó entre la validación y el insert: ahora la
            // validación ya la ve y responde lo de siempre.
            return $this->store($request, $zonaId, $matriz);
        }

        return redirect($evaluacion->ruta('edit'));
    }

    public function update(Request $request, $zonaId, string $matriz, $evaluacionId = null)
    {
        if ($evaluacionId === null && $this->varias($matriz)) {
            return $this->store($request, $zonaId, $matriz);
        }

        return SinPisar::enTurno($zonaId, fn () => $this->actualizar($request, $zonaId, $matriz, $evaluacionId));
    }

    private function actualizar(Request $request, $zonaId, string $matriz, $evaluacionId)
    {
        $user        = Auth::user();
        $instrumento = Catalogo::instrumento($matriz);
        $actual      = $this->buscar($zonaId, $matriz, $evaluacionId);

        if ($actual?->validada() && ! $user->esJefe()) {
            return back()->with('error', self::CERRADA);
        }

        // Antes de validar: si se rechaza, lo que se repinta es esto mismo, con
        // las filas numeradas igual que en los errores.
        $request->merge(array_map(
            Formulario::valor(...),
            $request->only(['nombre', 'observaciones', 'acciones_mejora', 'accion_estado'])
        ) + $instrumento->limpiar($request->all()));

        $request->validate(['accion_estado' => 'nullable|in:borrador,confirmado']);
        $estado = $user->esJefe() ? ($request->input('accion_estado') ?? 'borrador') : 'borrador';

        $etiquetas = $instrumento->etiquetas() + [
            'nombre' => 'nombre', 'observaciones' => 'observaciones', 'acciones_mejora' => 'acciones de mejora',
        ];
        $textos    = $evaluacionId === null ? ['observaciones', 'acciones_mejora'] : ['nombre', 'observaciones', 'acciones_mejora'];
        $juntas    = SinPisar::juntar($request, $actual ? array_intersect_key($actual->enviable(), $instrumento->limpiar([]) + array_flip($textos)) : [],
            $instrumento->limpiar($request->all()) + $request->only($textos), $actual?->user?->name);

        if ($pregunta = $juntas->pregunta($request, $etiquetas, $estado === 'confirmado')) {
            return $pregunta;
        }

        $generales = [
            'observaciones'   => 'nullable|string|max:5000',
            'acciones_mejora' => 'nullable|string|max:5000',
        ];
        if ($evaluacionId !== null) {
            $generales['nombre'] = $this->reglasNombre($zonaId, $matriz, $actual);
        }

        $request->validate($instrumento->reglas($estado === 'confirmado') + $generales, [], $etiquetas);

        $respuestas = $instrumento->limpiar($request->all());

        $evaluacion = $actual ?? new EvaluacionProducto(['zona_id' => $zonaId, 'matriz' => $matriz]);
        $evaluacion->fill([
            'user_id'    => $user->id,
            'estado'     => $estado,
            'respuestas' => $respuestas,
        ] + $request->only(array_keys($generales)));

        try {
            // En su propio punto de guardado: PostgreSQL da por perdida la
            // transacción entera si una inserción falla dentro.
            DB::transaction(function () use ($evaluacion) {
                $this->guardar($evaluacion);
            });
        } catch (UniqueConstraintViolationException) {
            // Otra persona la creó mientras tanto. Se repite entero, y no solo el
            // guardado, para volver a mirar si ya está validada.
            return $this->actualizar($request, $zonaId, $matriz, $evaluacionId);
        }

        if (! $instrumento->completa($respuestas)) {
            $avance = $instrumento->avance($respuestas);

            return redirect($evaluacion->ruta('edit'))->with(
                'success',
                $juntas->aviso("Borrador guardado. Llevas {$avance['respondidos']} de {$avance['total']} respuestas.")
            );
        }

        return redirect($evaluacion->ruta('resultados'))->with('success', $estado === 'confirmado'
            ? EvaluacionZonaController::VALIDADA
            : $juntas->aviso(EvaluacionZonaController::borradorCompleto()));
    }

    public function destroy($zonaId, string $matriz, $evaluacionId)
    {
        $evaluacion = $this->buscar($zonaId, $matriz, $evaluacionId);

        if ($evaluacion->validada() && ! Auth::user()->esJefe()) {
            return back()->with('error', self::CERRADA);
        }

        $evaluacion->delete();

        return redirect()->route('operativo.producto.matriz.edit', [$zonaId, $matriz])
            ->with('success', "«{$evaluacion->nombre}» se ha eliminado.");
    }

    /** Con punto de guardado: en PostgreSQL, un choque anula la transacción que hubiera abierta. */
    private function guardar(EvaluacionProducto $evaluacion): EvaluacionProducto
    {
        // Guardar sin cambios también cuenta como «última edición».
        EvaluacionProducto::query()->withSavepointIfNeeded(
            fn() => $evaluacion->exists && ! $evaluacion->isDirty() ? $evaluacion->touch() : $evaluacion->save()
        );

        return $evaluacion;
    }

    private function varias(string $matriz): bool
    {
        return Catalogo::ENTRADAS[$matriz]['varias'] !== null;
    }

    /** Con id, la que se pide o 404; sin id, la única de la zona si ya existe. */
    private function buscar($zonaId, string $matriz, $evaluacionId): ?EvaluacionProducto
    {
        abort_if($evaluacionId !== null && ! $this->varias($matriz), 404);

        $consulta = EvaluacionProducto::with('user')->where('zona_id', $zonaId)->where('matriz', $matriz);

        return $evaluacionId === null ? $consulta->first() : $consulta->findOrFail($evaluacionId);
    }

    private function buscarONueva(Zona $zona, string $matriz, $evaluacionId): EvaluacionProducto
    {
        return $this->buscar($zona->id, $matriz, $evaluacionId)
            ?? new EvaluacionProducto(['zona_id' => $zona->id, 'matriz' => $matriz]);
    }

    private function reglasNombre($zonaId, string $matriz, ?EvaluacionProducto $actual = null): array
    {
        return ['required', 'string', 'max:150', Rule::unique('evaluaciones_producto', 'nombre')
            ->where('zona_id', $zonaId)->where('matriz', $matriz)->ignore($actual)];
    }

    private function datosDeVista(Zona $zona, EvaluacionProducto $evaluacion): array
    {
        $instrumento = $evaluacion->instrumento();

        return [
            'zona'        => $zona,
            'evaluacion'  => $evaluacion,
            'instrumento' => $instrumento,
            'entrada'     => Catalogo::ENTRADAS[$evaluacion->matriz],
            'avance'      => $instrumento->avance($evaluacion->respuestas),
        ];
    }
}
