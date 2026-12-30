<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\SolicitudValidacion;
use App\Models\Zona;
use App\Servicios\Matriz;
use App\Servicios\Validaciones;
use Illuminate\Http\Request;

/** El equipo pide, el jefe responde. */
class ValidacionController extends Controller
{
    public const DEVUELTA = 'Matriz devuelta con tu comentario.';

    /** La bandeja del jefe: lo que le han pedido validar, lo más antiguo primero. */
    public function index(Request $request)
    {
        abort_unless($request->user()->esJefe(), 403, 'Solo un jefe de zona valida matrices.');

        return view('validaciones.index', [
            'solicitudes' => SolicitudValidacion::porResolver($request->user())
                ->with(['zona', 'evaluacionProducto', 'user'])->oldest('id')->get(),
        ]);
    }

    public function pedir(Request $request, $zona, string $matriz, ?string $evaluacion = null)
    {
        abort_unless($request->user()->esEquipo(), 403, 'La validación la pide el equipo de la zona.');

        $datos = $request->validateWithBag('validacion', ['mensaje' => 'nullable|string|max:1000']);
        $error = Validaciones::pedir(Matriz::buscar(Zona::findOrFail($zona), $matriz, $evaluacion), $request->user(), $datos['mensaje'] ?? null);

        return $error === null ? back()->with('success', 'Validación pedida.') : back()->with('error', $error);
    }

    public function retirar(Request $request, $zona, SolicitudValidacion $solicitud)
    {
        $this->deLaZona($zona, $solicitud);
        abort_unless($solicitud->user_id === $request->user()->id, 403, 'Solo quien la pidió puede retirarla.');

        return Validaciones::cerrar($solicitud, 'retirada', $request->user())
            ? back()->with('success', 'Solicitud retirada.')
            : back()->with('error', 'Esa solicitud ya estaba resuelta.');
    }

    public function validar(Request $request, $zona, SolicitudValidacion $solicitud)
    {
        $this->deLaZona($zona, $solicitud);
        abort_unless($request->user()->esJefe(), 403, 'Solo el jefe de la zona valida.');

        $vista = $request->input('vista');
        $error = Validaciones::validar($solicitud, $request->user(), is_string($vista) ? $vista : null);

        return $error === null
            ? redirect($solicitud->deLaMatriz()->url())->with('success', EvaluacionZonaController::VALIDADA)
            : back()->with('error', $error);
    }

    public function devolver(Request $request, $zona, SolicitudValidacion $solicitud)
    {
        $this->deLaZona($zona, $solicitud);
        abort_unless($request->user()->esJefe(), 403, 'Solo el jefe de la zona devuelve una matriz.');

        $datos = $request->validateWithBag('validacion', ['comentario' => 'required|string|max:1000'], [
            'comentario.required' => 'Escribe qué hay que corregir.',
        ]);

        return Validaciones::devolver($solicitud, $request->user(), $datos['comentario'])
            ? back()->with('success', self::DEVUELTA)
            : back()->with('error', 'Esa solicitud ya estaba resuelta.');
    }

    private function deLaZona($zona, SolicitudValidacion $solicitud): void
    {
        abort_unless($solicitud->zona_id === (int) $zona, 404);
    }
}
