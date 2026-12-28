<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccesoSoporte;
use App\Models\Bitacora;
use App\Models\Organizacion;
use Illuminate\Support\Facades\Auth;

class OrganizacionController extends Controller
{
    private function mia(): Organizacion
    {
        return Auth::user()->organizacion ?? abort(404);
    }

    public function show()
    {
        $organizacion = $this->mia()->loadCount(['usuarios', 'zonas']);

        return view('admin.organizacion', [
            'organizacion' => $organizacion,
            'actividad'    => Bitacora::with('user')->where('organizacion_id', $organizacion->id)->latest('id')->limit(20)->get(),
            'soporte'      => $organizacion->soporteAbierto(),
            'accesos'      => $organizacion->accesosSoporte()->with(['abiertoPor', 'zonasVistas'])->latest('id')->limit(10)->get(),
        ]);
    }

    public function abrirSoporte()
    {
        $organizacion = $this->mia();

        if ($organizacion->soporteAbierto() === null) {
            $organizacion->accesosSoporte()->create([
                'abierto_por_user_id' => Auth::id(),
                'hasta'               => now()->addHours(AccesoSoporte::HORAS),
            ]);
        }

        return back()->with('success', 'Soporte puede ver tus zonas durante ' . AccesoSoporte::HORAS . ' horas.');
    }

    public function cerrarSoporte()
    {
        $this->mia()->soporteAbierto()?->update(['cerrado_at' => now()]);

        return back()->with('success', 'Soporte ya no puede ver tus zonas.');
    }
}
