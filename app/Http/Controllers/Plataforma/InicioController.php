<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Invitacion;
use App\Models\Organizacion;
use App\Models\User;
use App\Servicios\AvisosAdmin;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Cuánto se usa la aplicación en cada cliente, no quién hizo qué. */
class InicioController extends Controller
{
    public function index()
    {
        $clientes = Organizacion::with('licencia')->withCount(['usuarios', 'administradores', 'zonas'])->orderBy('nombre')->get();
        $limite   = now()->subDays(AvisosAdmin::DIAS_PARADA);

        $uso = DB::table('actividad')->join('zonas', 'zonas.id', '=', 'actividad.zona_id')
            ->groupBy('zonas.organizacion_id')
            ->selectRaw('zonas.organizacion_id, max(actividad.created_at) as ultima, count(distinct case when actividad.created_at >= ? then actividad.user_id end) as personas', [$limite])
            ->get()->keyBy('organizacion_id')
            ->map(fn ($u) => ['ultima' => Carbon::parse($u->ultima), 'personas' => (int) $u->personas]);

        $activos  = $clientes->where('activa', true);
        $atencion = $activos->map(fn (Organizacion $c) => ['cliente' => $c, 'texto' => match (true) {
            $c->administradores_count === 0 => 'Nadie lo administra todavía.',
            ($uso[$c->id]['ultima'] ?? $c->created_at)?->lt($limite) => 'Sin actividad en los últimos ' . AvisosAdmin::DIAS_PARADA . ' días.',
            default => null,
        }])->whereNotNull('texto')->values();

        return view('plataforma.inicio', [
            'cifras'       => ['activos' => $activos->count(), 'zonas' => $activos->sum('zonas_count'), 'personas' => $activos->sum('usuarios_count')],
            'hayClientes'  => $clientes->isNotEmpty(),
            'atencion'     => $atencion,
            // Primero las que antes vencen; las que no tienen, al final.
            'renovar'      => $activos->filter(fn (Organizacion $c) => $c->licencia === null || $c->licencia->hito() !== null)
                ->sortBy(fn (Organizacion $c) => $c->licencia?->diasQueQuedan() ?? PHP_INT_MAX)->values(),
            // Primero los que más recientemente se han usado.
            'clientes'     => $activos->sortByDesc(fn (Organizacion $c) => $uso[$c->id]['ultima'] ?? null)->take(10),
            'uso'          => $uso,
            'invitaciones' => Invitacion::pendientes()->where('role_id', User::ROL_ADMIN)->with('organizacion')->get(),
        ]);
    }
}
