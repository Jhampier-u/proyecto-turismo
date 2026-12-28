<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\Zona;
use App\Servicios\EstadoProducto;
use App\Servicios\EstadoZona;
use App\Servicios\FichaProducto;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** El módulo Producto de una zona: su página y su ficha. */
class ProductoController extends Controller
{
    public function show($zonaId)
    {
        $zona     = Zona::with('lugar', 'jefe', 'equipo', 'tareas.user')->findOrFail($zonaId);
        $producto = new EstadoProducto($zona, Auth::user());

        return view('operativo.producto.panel', [
            'zona' => $zona,
            'tareas' => $zona->tareas->keyBy('matriz'),
            'grupos' => $producto->grupos(),
            'veredictos' => $producto->veredictos(),
            'hayValidadas' => $producto->hayValidadas(),
            'progreso' => [
                'diagnostico' => EstadoZona::progresoDe(collect([$zona]))[$zona->id],
                'producto'    => $producto->desglose(),
            ],
        ]);
    }

    public function ficha($zonaId)
    {
        $zona = Zona::findOrFail($zonaId);

        // Mismas opciones que la de Diagnóstico: ver FichaZonaController.
        return Pdf::setOption(['defaultFont' => 'DejaVu Sans', 'isFontSubsettingEnabled' => true])
            ->loadView('operativo.producto.ficha-pdf', FichaProducto::datos($zona, Auth::user()))
            ->setPaper('a4')
            ->download('ficha-producto-' . Str::slug($zona->nombre) . '.pdf');
    }
}
