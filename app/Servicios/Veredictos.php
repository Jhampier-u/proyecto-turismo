<?php

namespace App\Servicios;

use App\Matrices\Concentracion;
use App\Matrices\Frecuentacion;
use App\Matrices\Irritacion;
use App\Matrices\Percepcion;
use App\Matrices\Potencialidad;
use App\Matrices\Registro;
use App\Models\EvaluacionConcentracion;
use App\Models\EvaluacionFet;
use App\Models\EvaluacionFit;
use App\Models\EvaluacionIrritacion;
use App\Models\EvaluacionPaisaje;
use App\Models\EvaluacionPercepcion;
use App\Models\EvaluacionPotencialidad;
use App\Models\EvaluacionValoracionTerritorial;
use App\Models\FrecuentacionConfig;
use App\Models\InvolucradosConfig;
use App\Models\VocacionTuristicaTerritorio;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * El resultado de cada matriz validada de una zona, ya leído.
 *
 * No calcula ninguna fórmula: llama a las que ya existen (App\Matrices, los
 * accesores de los modelos y VocacionTuristicaTerritorio::calcular). Solo una
 * matriz VALIDADA da veredicto: un borrador todavía puede cambiar y no se
 * presenta como diagnóstico.
 */
final class Veredictos
{
    private const TONO_VOCACION = [
        'Alta Vocación Turística'    => 'bueno',
        'Mediana Vocación Turística' => 'medio',
        'Baja Vocación Turística'    => 'bajo',
    ];

    /**
     * @return array<string, ?Veredicto> una entrada por cada clave de
     *         Registro::ENTRADAS salvo el inventario y lo que no está en la
     *         licencia, en su mismo orden.
     */
    public static function deZona(Zona $zona, ?array $validadas = null): array
    {
        $validadas ??= self::validadas($zona);

        $resultado = [];
        foreach (array_keys(Registro::ENTRADAS) as $clave) {
            if ($clave === 'inventario' || ! $zona->incluye($clave)) {
                continue;
            }

            $resultado[$clave] = self::veredicto($clave, $validadas, $zona);
        }

        return $resultado;
    }

    /**
     * Lo mismo que deZona() para varias zonas y solo las claves pedidas, con
     * un número de consultas que depende de las claves y no de las zonas.
     *
     * @param  EloquentCollection<int, Zona> $zonas
     * @param  list<string> $claves claves de Registro::ENTRADAS salvo el inventario
     * @return array<int, array<string, ?Veredicto>> zona_id => clave => veredicto
     */
    public static function deZonas(EloquentCollection $zonas, array $claves): array
    {
        $matrices = array_values(array_unique(array_merge(...array_map(
            fn(string $clave) => Registro::ENTRADAS[$clave]['depende_de'] ?: [$clave],
            $claves
        ))));

        // Los veredictos de las dos listas cuentan sus filas.
        $zonas->loadMissing('organizacion.licencia');
        $zonas->loadMissing(array_values(array_intersect_key(
            ['involucrados' => 'involucrados', 'frecuentacion' => 'frecuentacionSitios'],
            array_flip($matrices)
        )));

        $validadas = self::validadasDe($zonas, $matrices);

        return $zonas->mapWithKeys(fn(Zona $zona) => [$zona->id => array_combine($claves, array_map(
            fn(string $clave) => $zona->incluye($clave) ? self::veredicto($clave, $validadas[$zona->id], $zona) : null,
            $claves
        ))])->all();
    }

    private static function veredicto(string $clave, array $validadas, Zona $zona): ?Veredicto
    {
        return $clave === 'vtt'
            ? self::vtt($validadas['fit'], $validadas['fet'])
            : self::de($clave, $validadas[$clave], $zona);
    }

    /**
     * La evaluación de cada matriz de la zona si está validada, o null, con
     * una consulta por matriz.
     * Quien además necesite los modelos (la ficha PDF) la carga una vez y la
     * pasa a deZona().
     *
     * @return array<string, ?Model> clave de Registro::matrices() => evaluación confirmada o null
     */
    public static function validadas(Zona $zona): array
    {
        return self::validadasDe(collect([$zona]), array_keys(Registro::matrices()))[$zona->id];
    }

    /**
     * La única regla de «validada» de los veredictos, con una consulta por matriz
     * haya una zona o cincuenta. `zona_id` es único en las diez tablas, así
     * que ninguna fila pisa a otra.
     *
     * @param  Collection<int, Zona> $zonas
     * @param  list<string> $claves claves de Registro::matrices()
     * @return array<int, array<string, ?Model>> zona_id => clave => evaluación confirmada o null
     */
    private static function validadasDe(Collection $zonas, array $claves): array
    {
        $validadas = $zonas->mapWithKeys(fn(Zona $z) => [$z->id => array_fill_keys($claves, null)])->all();

        foreach ($claves as $clave) {
            $filas = Registro::ENTRADAS[$clave]['modelo']::whereIn('zona_id', $zonas->pluck('id'))
                ->where('estado', 'confirmado')
                ->get();

            foreach ($filas as $fila) {
                $validadas[$fila->zona_id][$clave] = $fila;
            }
        }

        return $validadas;
    }

    /**
     * Los actores o sitios de la zona: la relación ya cargada si la hay (la
     * ficha la carga para sus tablas), o una consulta si no.
     */
    private static function lista(Zona $zona, string $relacion): Collection
    {
        return $zona->relationLoaded($relacion) ? $zona->$relacion : $zona->$relacion()->get();
    }

    private static function de(string $clave, ?Model $e, Zona $zona): ?Veredicto
    {
        if ($e === null) {
            return null;
        }

        return match ($clave) {
            'fit'                    => self::media($e->fit),
            'fet'                    => self::media($e->fet),
            'potencialidad'          => self::potencialidad($e),
            'paisaje'                => self::paisaje($e),
            'valoracion_territorial' => self::valoracion($e),
            'percepcion'             => self::percepcion($e),
            'irritacion'             => self::irritacion($e),
            'concentracion'          => self::concentracion($e),
            'involucrados'           => self::involucrados($zona),
            'frecuentacion'          => self::frecuentacion($e, $zona),
        };
    }

    private static function dos(float $valor): string
    {
        return number_format($valor, 2, '.', '');
    }

    private static function media(?float $media): ?Veredicto
    {
        if ($media === null) {
            return null;
        }

        return new Veredicto(
            self::dos($media) . ' / 3',
            null,
            self::TONO_VOCACION[VocacionTuristicaTerritorio::vocacionPara($media)]
        );
    }

    private static function vtt(?EvaluacionFit $fit, ?EvaluacionFet $fet): ?Veredicto
    {
        if ($fit?->fit === null || $fet?->fet === null) {
            return null;
        }

        $r = VocacionTuristicaTerritorio::calcular($fit->fit, $fet->fet);

        return new Veredicto(self::dos($r['vtt']), $r['vocacion_texto'], self::TONO_VOCACION[$r['vocacion_texto']]);
    }

    private static function potencialidad(EvaluacionPotencialidad $e): ?Veredicto
    {
        $cuadrante = Potencialidad::cuadrante($e->fn_total, $e->fx_total);
        if ($cuadrante === null) {
            return null;
        }

        $tono = match ($cuadrante) {
            Potencialidad::CUADRANTES['alto']     => 'bueno',
            Potencialidad::CUADRANTES['endogeno'],
            Potencialidad::CUADRANTES['exogeno']  => 'medio',
            Potencialidad::CUADRANTES['bajo']     => 'bajo',
        };

        return new Veredicto('FN ' . self::dos($e->fn_total) . ' · FX ' . self::dos($e->fx_total), $cuadrante, $tono);
    }

    private static function paisaje(EvaluacionPaisaje $e): ?Veredicto
    {
        if ($e->paisaje_total === null) {
            return null;
        }

        // Sin default: un escenario renombrado lanza UnhandledMatchError en
        // vez de pasar en silencio por «medio».
        $nombre = $e->escenario['nombre'];
        $tono   = match ($nombre) {
            'Eficiente'                       => 'bueno',
            'Proactivo', 'Neutro', 'Reactivo' => 'medio',
            'Inexistente'                     => 'bajo',
        };

        return new Veredicto(self::dos($e->paisaje_total) . ' / 5', $nombre, $tono);
    }

    private static function valoracion(EvaluacionValoracionTerritorial $e): ?Veredicto
    {
        if ($e->ct_total === null || $e->uc_total === null) {
            return null;
        }

        $cuadrante = $e->cuadrante;
        $tono = match ($cuadrante) {
            'Territorio a Priorizar para el Turismo IV'                     => 'bueno',
            'Territorio con Limitación II', 'Territorio con Limitación III' => 'medio',
            'Territorio No Apto para el Turismo'                            => 'bajo',
        };

        return new Veredicto('CT ' . self::dos($e->ct_total) . ' · UC ' . self::dos($e->uc_total), $cuadrante, $tono);
    }

    private static function percepcion(EvaluacionPercepcion $e): ?Veredicto
    {
        if ($e->percepcion_total === null) {
            return null;
        }

        $lectura = Percepcion::interpretacion($e->percepcion_total);
        $tono = [
            'Percepción Favorable'    => 'bueno',
            'Percepción Moderada'     => 'medio',
            'Percepción Desfavorable' => 'bajo',
        ][$lectura];

        return new Veredicto(number_format($e->percepcion_total * 100, 1, '.', '') . ' %', $lectura, $tono);
    }

    private static function irritacion(EvaluacionIrritacion $e): ?Veredicto
    {
        if ($e->visitantes_promedio === null || $e->residentes_promedio === null) {
            return null;
        }

        // Escala inversa: la peor de las dos es la mayor.
        $peor = Irritacion::clasificar(max($e->visitantes_promedio, $e->residentes_promedio));
        $tono = ['Bajo' => 'bueno', 'Moderado' => 'medio', 'Crítico' => 'bajo'][$peor];

        return new Veredicto(self::dos($e->visitantes_promedio) . ' · ' . self::dos($e->residentes_promedio), $peor, $tono);
    }

    private static function concentracion(EvaluacionConcentracion $e): Veredicto
    {
        $atractivos = 0;
        foreach (Concentracion::ATRACTIVOS as $tipos) {
            foreach ($tipos as $campos) {
                foreach (array_keys($campos) as $campo) {
                    $atractivos += (int) $e->$campo;
                }
            }
        }

        $planta = 0;
        foreach (Concentracion::PLANTA as $campos) {
            foreach (array_keys($campos) as $campo) {
                $planta += (int) $e->$campo;
            }
        }

        return new Veredicto("{$atractivos} atractivos", "{$planta} establecimientos", 'neutro');
    }

    private static function involucrados(Zona $zona): Veredicto
    {
        // No se revisa la completitud: validar() rechaza una lista vacía o con
        // actores incompletos, y editar un actor la reabre a borrador
        // (InvolucradosController::reabrirSiConfirmada).
        $actores     = self::lista($zona, 'involucrados');
        $definitivos = $actores->filter(fn($a) => $a->tipo_mitchell === 'Definitivo')->count();

        return new Veredicto(
            $actores->count() . ($actores->count() === 1 ? ' actor' : ' actores'),
            $definitivos . ($definitivos === 1 ? ' definitivo' : ' definitivos'),
            'neutro'
        );
    }

    private static function frecuentacion(FrecuentacionConfig $config, Zona $zona): ?Veredicto
    {
        $sitios = self::lista($zona, 'frecuentacionSitios');

        if ($sitios->isEmpty() || $config->st === null || $config->st <= 0
            || $sitios->contains(fn($s) => ! $s->estaCompleto())) {
            return null;
        }

        $ieft = Frecuentacion::ieft($sitios->map(fn($s) => Frecuentacion::ietp($s->det, $config->st))->all());

        return new Veredicto(
            Frecuentacion::indice($ieft),
            $sitios->count() . ($sitios->count() === 1 ? ' sitio' : ' sitios'),
            'neutro'
        );
    }
}
