<?php

namespace Tests\Concerns;

use App\Matrices\Concentracion;
use App\Matrices\Involucrados;
use App\Models\EvaluacionConcentracion;
use App\Models\EvaluacionFet;
use App\Models\EvaluacionFit;
use App\Models\EvaluacionIrritacion;
use App\Models\EvaluacionPaisaje;
use App\Models\EvaluacionPercepcion;
use App\Models\EvaluacionPotencialidad;
use App\Models\EvaluacionValoracionTerritorial;
use App\Models\FrecuentacionConfig;
use App\Models\Involucrado;
use App\Models\InvolucradosConfig;
use App\Models\SitioFrecuentacion;
use App\Models\Zona;

/**
 * Crea evaluaciones con sus totales ya escritos, sin pasar por los
 * formularios: los veredictos leen totales guardados, y fijarlos a mano deja
 * cada test leer como una tabla de entrada y salida.
 */
trait CreaEvaluacionesValidadas
{
    protected function fitCon(Zona $zona, float $fit, string $estado = 'confirmado'): EvaluacionFit
    {
        return EvaluacionFit::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'fit' => $fit]);
    }

    protected function fetCon(Zona $zona, float $fet, string $estado = 'confirmado'): EvaluacionFet
    {
        return EvaluacionFet::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'fet' => $fet]);
    }

    protected function potencialidadCon(Zona $zona, ?float $fn, ?float $fx, string $estado = 'confirmado'): EvaluacionPotencialidad
    {
        return EvaluacionPotencialidad::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'fn_total' => $fn, 'fx_total' => $fx]);
    }

    protected function paisajeCon(Zona $zona, float $total, string $estado = 'confirmado'): EvaluacionPaisaje
    {
        return EvaluacionPaisaje::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'paisaje_total' => $total]);
    }

    protected function valoracionCon(Zona $zona, float $ct, float $uc, string $estado = 'confirmado'): EvaluacionValoracionTerritorial
    {
        $e = new EvaluacionValoracionTerritorial(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado]);
        $e->ct_total = $ct;
        $e->uc_total = $uc;
        $e->save();

        return $e;
    }

    protected function percepcionCon(Zona $zona, float $total, string $estado = 'confirmado'): EvaluacionPercepcion
    {
        return EvaluacionPercepcion::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'percepcion_total' => $total]);
    }

    protected function irritacionCon(Zona $zona, float $visitantes, float $residentes, string $estado = 'confirmado'): EvaluacionIrritacion
    {
        return EvaluacionIrritacion::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'visitantes_promedio' => $visitantes, 'residentes_promedio' => $residentes]);
    }

    /** Todos los conteos a $cada, así los totales salen de multiplicar. */
    protected function concentracionCon(Zona $zona, int $cada, string $estado = 'confirmado'): EvaluacionConcentracion
    {
        return EvaluacionConcentracion::create(
            ['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado]
            + array_fill_keys(Concentracion::campos(), $cada)
        );
    }

    /** @param list<array{0: string, 1: bool, 2: bool, 3: bool}> $actores nombre, poder, legitimidad, urgencia */
    protected function involucradosCon(Zona $zona, array $actores, string $estado = 'confirmado'): InvolucradosConfig
    {
        foreach ($actores as $i => [$nombre, $p, $l, $u]) {
            Involucrado::create(
                ['zona_id' => $zona->id, 'nombre' => $nombre, 'orden' => $i + 1,
                 'tiene_poder' => $p, 'tiene_legitimidad' => $l, 'tiene_urgencia' => $u]
                + array_fill_keys(Involucrados::campos(), 1)
            );
        }

        return InvolucradosConfig::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado]);
    }

    /** @param list<float> $dets */
    protected function frecuentacionCon(Zona $zona, float $st, array $dets, string $estado = 'confirmado'): FrecuentacionConfig
    {
        foreach ($dets as $i => $det) {
            SitioFrecuentacion::create(['zona_id' => $zona->id, 'nombre' => 'Sitio ' . ($i + 1), 'orden' => $i + 1, 'det' => $det]);
        }

        return FrecuentacionConfig::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'st' => $st]);
    }
}
