<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitacion;
use App\Models\Lugar;
use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\Actividades;
use App\Servicios\AvisosAdmin;
use App\Servicios\EstadoProducto;
use App\Servicios\EstadoZona;
use App\Servicios\UltimaEdicion;
use App\Servicios\Veredictos;

class PanelController extends Controller
{
    public function index()
    {
        // Los ids de rol salen del seeder, no son constantes: se leen de una
        // vez en lugar de consultar por cada rol.
        $idRol = Role::pluck('id', 'nombre');

        $cifras = [
            'usuarios' => User::count(),
            'jefes'    => User::where('role_id', $idRol['jefe_zona'] ?? null)->count(),
            'equipo'   => User::where('role_id', $idRol['equipo'] ?? null)->count(),
            'lugares'  => Lugar::count(),
            'zonas'    => Zona::count(),
        ];

        // Los avisos miran TODAS las zonas; la tabla, solo su página. Un aviso
        // que saliera al llegar a la página 3 no avisaría de nada.
        $todas     = Zona::with('jefe')->orderBy('nombre')->orderBy('id')->get();
        $progreso  = EstadoZona::progresoDe($todas);
        $producto  = EstadoProducto::progresoDe($todas);
        $ediciones = UltimaEdicion::deZonas($todas);
        $avisos    = AvisosAdmin::de($todas, $progreso, $ediciones, $producto);

        $zonas      = Zona::with('jefe')->orderBy('nombre')->orderBy('id')->paginate(10);
        $veredictos = Veredictos::deZonas($zonas->getCollection(), ['vtt']);

        return view('admin.dashboard', compact('cifras', 'avisos', 'zonas', 'progreso', 'producto', 'ediciones', 'veredictos') + [
            'actividad'    => Actividades::recientes($todas->modelKeys()),
            'invitaciones' => Invitacion::pendientes()->where('role_id', '!=', User::ROL_ADMIN)->with(['zona', 'role'])->get(),
        ]);
    }
}
