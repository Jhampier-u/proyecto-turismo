<?php

namespace App\Servicios;

use App\Models\Licencia;
use App\Models\Tarea;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

final class Licencias
{
    private const DESDE = 60;

    /** El servidor no tiene tareas programadas: esto lo llama quien abre su inicio. */
    public static function avisarUnaVezAlDia(): void
    {
        if (Cache::add('licencias-avisadas:' . Tarea::hoy()->toDateString(), true, now()->addDay())) {
            // Un fallo al avisar no puede dejar a nadie sin su inicio.
            rescue(fn () => self::avisar());
        }
    }

    public static function avisar(): void
    {
        $licencias = Licencia::with('organizacion')
            ->whereDate('fin', '<=', Tarea::hoy()->addDays(self::DESDE))
            ->whereRelation('organizacion', 'activa', true)->get();

        foreach ($licencias as $licencia) {
            $hito = $licencia->hito();

            // Marcarla es comprobarla: dos visitas a la vez no avisan dos veces.
            $toca = Licencia::whereKey($licencia->id)
                ->where(fn ($q) => $q->whereNull('avisada')->orWhere('avisada', '!=', $hito))->update(['avisada' => $hito]);

            if ($toca === 0) {
                continue;
            }

            $cliente = $licencia->organizacion;
            // Quien abre la página puede ser de otro cliente: sin filtros de organización.
            $personas = fn (int $rol) => User::withoutGlobalScopes()->where('role_id', $rol);

            Avisos::dar($personas(User::ROL_ADMIN)->where('organizacion_id', $cliente->id)->get(), 'licencia',
                'Licencia: ' . lcfirst($licencia->situacion()), route('admin.organizacion', absolute: false), incluirme: true);
            Avisos::dar($personas(User::ROL_SUPERADMIN)->get(), 'licencia',
                "Licencia de {$cliente->nombre}: " . lcfirst($licencia->situacion()), route('plataforma.clientes.show', $cliente, false), incluirme: true);
        }
    }
}
