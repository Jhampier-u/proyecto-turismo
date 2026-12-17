<?php

namespace App\Servicios;

use App\Matrices\Concentracion;
use App\Matrices\ConcentracionCalculo;
use App\Matrices\Fet;
use App\Matrices\Fit;
use App\Matrices\Frecuentacion;
use App\Matrices\Paisaje;
use App\Matrices\Percepcion;
use App\Matrices\Potencialidad;
use App\Matrices\Registro;
use App\Matrices\ValoracionTerritorial;
use App\Models\EvaluacionValoracionTerritorial;
use App\Models\VocacionTuristicaTerritorio;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Model;

/**
 * Los datos de la ficha PDF de una zona: portada, una sección por matriz
 * validada (una tabla por bloques, no criterio a criterio), los gráficos y
 * el inventario. Cada sección es {clave, nombre, veredicto, columnas, filas}:
 * la plantilla pinta todas igual.
 *
 * Qué matriz tiene sección lo decide Veredictos (un veredicto no nulo); las
 * tablas leen las evaluaciones validadas, cargadas una sola vez.
 */
final class FichaZona
{
    /**
     * La aplicación guarda y calcula en UTC, pero la ficha impresa la leen
     * personas en Ecuador: su fecha de generación va en su hora local.
     */
    public const ZONA_HORARIA = 'America/Guayaquil';

    public static function datos(Zona $zona): array
    {
        $zona->loadMissing('lugar.provincia', 'jefe', 'equipo', 'inventarios.categoria.padre');
        $veredictos = Veredictos::deZona($zona);

        // Cada evaluación validada, una vez: la reusan tablas y gráficos.
        $validadas = [];
        foreach (Registro::matrices() as $clave => $entrada) {
            $evaluacion = $entrada['modelo']::where('zona_id', $zona->id)->first();
            $validadas[$clave] = $evaluacion?->estado === 'confirmado' ? $evaluacion : null;
        }

        $secciones  = [];
        $pendientes = [];

        foreach ($veredictos as $clave => $veredicto) {
            $nombre = Registro::ENTRADAS[$clave]['nombre'];

            if ($veredicto === null) {
                $pendientes[] = $nombre;
                continue;
            }

            [$columnas, $filas] = self::tabla($clave, $validadas, $zona);

            $secciones[] = compact('clave', 'nombre', 'veredicto', 'columnas', 'filas');
        }

        return [
            'zona'       => $zona,
            'veredictos' => $veredictos,
            'secciones'  => $secciones,
            'pendientes' => $pendientes,
            'graficos'   => self::graficos($veredictos, $validadas),
            'generada'   => now()->setTimezone(self::ZONA_HORARIA),
        ];
    }

    private static function pct(float $peso): string
    {
        return round($peso * 100) . ' %';
    }

    private static function dos(?float $v): string
    {
        return $v === null ? '—' : number_format($v, 2, '.', '');
    }

    /**
     * @param array<string, ?Model> $validadas
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    private static function tabla(string $clave, array $validadas, Zona $zona): array
    {
        $e = $validadas[$clave] ?? null;

        return match ($clave) {
            'fit' => [['Variable', 'Peso', 'Media', 'Aporte'], array_values(array_map(
                fn(string $k, array $b) => [$b['nombre'], self::pct($b['peso']), self::dos($e->{"media_{$k}"}), self::dos($e->{"fit_{$k}"})],
                array_keys(Fit::BLOQUES), Fit::BLOQUES
            ))],
            'fet' => [['Variable', 'Peso', 'Media', 'Aporte'], array_values(array_map(
                fn(string $k, array $b) => [$b['nombre'], self::pct($b['peso']), self::dos($e->{"media_{$k}"}), self::dos($e->{"fet_{$k}"})],
                array_keys(Fet::BLOQUES), Fet::BLOQUES
            ))],
            // Los pesos de la VTT son privados de su modelo: aquí solo se rotulan.
            'vtt' => [['Factor', 'Peso', 'Valor'], [
                ['Factores intrínsecos (FIT)', '60 %', self::dos($validadas['fit']->fit)],
                ['Factores extrínsecos (FET)', '40 %', self::dos($validadas['fet']->fet)],
            ]],
            'potencialidad' => [['Factor', 'Calificación (0–2)'], [
                ['Factores endógenos (FN)', self::dos($e->fn_total)],
                ['Factores exógenos (FX)', self::dos($e->fx_total)],
            ]],
            // Un promedio null no tiene lectura: lecturaDe() lo tomaría por 0, «Bajo».
            'paisaje' => [['Categoría', 'Peso', 'Promedio', 'Lectura'], array_values(array_map(
                fn(string $c, array $cat) => [
                    $cat['nombre'], self::pct($cat['peso']), self::dos($e->{"{$c}_promedio"}),
                    $e->{"{$c}_promedio"} === null ? '—' : $e->lecturaDe($c),
                ],
                array_keys(Paisaje::CATEGORIAS), Paisaje::CATEGORIAS
            ))],
            'valoracion_territorial' => [['Dimensión', 'Calificación (0–2)'], [
                ['Contenido Territorial (CT)', self::dos($e->ct_total)],
                ['Ubicación y Conectividad (UC)', self::dos($e->uc_total)],
            ]],
            'percepcion' => [['Categoría', 'Peso', 'Media (1–3)', 'Valor ponderado'], array_values(array_map(
                fn(string $c, array $cat) => [
                    $cat['nombre'], self::pct($cat['peso']),
                    self::dos($e->{'media_' . strtolower($c)}),
                    $e->{'pond_' . strtolower($c)} === null ? '—' : number_format($e->{'pond_' . strtolower($c)}, 3, '.', ''),
                ],
                array_keys(Percepcion::$categorias), Percepcion::$categorias
            ))],
            'irritacion' => [['Grupo', 'Promedio (0–10)', 'Clasificación'], [
                ['Visitantes', self::dos($e->visitantes_promedio), $e->clasificacion_visitantes ?? '—'],
                ['Residentes', self::dos($e->residentes_promedio), $e->clasificacion_residentes ?? '—'],
            ]],
            'concentracion' => self::tablaConcentracion($e),
            'involucrados'  => [['Actor', 'Poder', 'Legitimidad', 'Urgencia', 'Tipo de Mitchell'],
                $zona->involucrados()->get()->map(fn($a) => [
                    $a->nombre,
                    (string) ($a->grado('poder') ?? '—'),
                    (string) ($a->grado('legitimidad') ?? '—'),
                    (string) ($a->grado('urgencia') ?? '—'),
                    $a->tipo_mitchell,
                ])->all()],
            'frecuentacion' => self::tablaFrecuentacion($e, $zona),
        };
    }

    private static function tablaConcentracion(Model $e): array
    {
        // Conteos sin hueco: validar exige los 113 campos. El (int) solo
        // protege la ficha de un dato viejo; no inventa un resultado nuevo.
        $filas = [];

        foreach (Concentracion::ATRACTIVOS as $categoria => $tipos) {
            $suma = 0;
            foreach ($tipos as $campos) {
                foreach (array_keys($campos) as $campo) {
                    $suma += (int) $e->$campo;
                }
            }
            $filas[] = ["Atractivos: {$categoria}", (string) $suma, '—', '—'];
        }

        $conteos = [];
        foreach (Concentracion::PLANTA as $sector => $campos) {
            foreach (array_keys($campos) as $campo) {
                $conteos[$sector][$campo] = (int) $e->$campo;
            }
        }

        foreach (ConcentracionCalculo::planta($conteos) as $sector => $r) {
            $filas[] = [
                $sector,
                (string) $r['sia'],
                $r['pi'] === null ? '—' : number_format($r['pi'], 2, '.', ''),
                number_format($r['ict'] * 100, 2, '.', '') . ' %',
            ];
        }

        return [['Grupo', 'Cantidad (Sia)', 'Pi', 'ICT'], $filas];
    }

    /**
     * Solo llega aquí con todos los sitios completos y ST > 0: si no,
     * Veredictos no da veredicto y la matriz va a pendientes.
     */
    private static function tablaFrecuentacion(Model $config, Zona $zona): array
    {
        $filas = [];
        $ietps = [];

        foreach ($zona->frecuentacionSitios()->get() as $sitio) {
            $ietp    = Frecuentacion::ietp($sitio->det, $config->st);
            $ietps[] = $ietp;
            $filas[] = [$sitio->nombre, number_format($sitio->det, 2, '.', ''), number_format($ietp, 4, '.', '')];
        }

        $filas[] = ['ÍEFT del territorio (ST ' . number_format($config->st, 2, '.', '') . ')', '', number_format(Frecuentacion::ieft($ietps), 4, '.', '')];

        return [['Sitio', 'DET', 'ÍETP'], $filas];
    }

    /**
     * Cada gráfico con lo que necesita para leerse impreso: el medidor, sus
     * tres franjas; cada plano, su leyenda por esquina y la línea de ejes.
     *
     * @param array<string, ?Veredicto> $veredictos
     * @param array<string, ?Model>     $validadas
     */
    private static function graficos(array $veredictos, array $validadas): array
    {
        $g = ['vtt' => null, 'potencialidad' => null, 'valoracion_territorial' => null];

        // El valor sale de FIT y FET, como el veredicto, no de su cifra ya
        // formateada.
        if ($veredictos['vtt']) {
            $vtt = VocacionTuristicaTerritorio::calcular($validadas['fit']->fit, $validadas['fet']->fet)['vtt'];
            $g['vtt'] = [
                'uri'    => GraficosFicha::dataUri(GraficosFicha::medidorVtt($vtt)),
                'bandas' => self::bandasVtt(),
            ];
        }

        if ($veredictos['potencialidad']) {
            $e = $validadas['potencialidad'];
            $g['potencialidad'] = [
                'uri'     => GraficosFicha::dataUri(
                    GraficosFicha::plano($e->fn_total, $e->fx_total, GraficosFicha::COLORES_POTENCIALIDAD)
                ),
                'leyenda' => self::leyenda(
                    fn(float $x, float $y) => Potencialidad::cuadrante($x, $y),
                    Potencialidad::UMBRAL_CUADRANTE,
                    GraficosFicha::COLORES_POTENCIALIDAD,
                    $veredictos['potencialidad']->lectura,
                ),
                'ejes'    => 'Horizontal: FN · Vertical: FX · corte en ' . self::dos(Potencialidad::UMBRAL_CUADRANTE),
            ];
        }

        if ($veredictos['valoracion_territorial']) {
            $e = $validadas['valoracion_territorial'];
            $g['valoracion_territorial'] = [
                'uri'     => GraficosFicha::dataUri(
                    GraficosFicha::plano($e->ct_total, $e->uc_total, GraficosFicha::COLORES_VALORACION)
                ),
                'leyenda' => self::leyenda(
                    fn(float $x, float $y) => (new EvaluacionValoracionTerritorial())
                        ->forceFill(['ct_total' => $x, 'uc_total' => $y])->cuadrante,
                    ValoracionTerritorial::UMBRAL,
                    GraficosFicha::COLORES_VALORACION,
                    $veredictos['valoracion_territorial']->lectura,
                ),
                'ejes'    => 'Horizontal: CT · Vertical: UC · corte en ' . self::dos(ValoracionTerritorial::UMBRAL),
            ];
        }

        return $g;
    }

    /**
     * Nombre, color y «es el de la zona» de cada esquina de un plano.
     *
     * El nombre no se copia: se pregunta a la propia clasificación de la
     * matriz por un punto de cada esquina (0 queda por debajo del corte; el
     * corte mismo, por encima). Así la leyenda no puede contradecir al
     * veredicto ni al color del plano.
     *
     * @param callable(float, float): string $cuadranteDe
     * @param array<string, string> $colores claves de GraficosFicha::COLORES_*
     * @return array<string, array{nombre: string, color: string, actual: bool}>
     */
    private static function leyenda(callable $cuadranteDe, float $umbral, array $colores, ?string $actual): array
    {
        $puntos = [
            'arriba_izquierda' => [0.0, $umbral],
            'arriba_derecha'   => [$umbral, $umbral],
            'abajo_izquierda'  => [0.0, 0.0],
            'abajo_derecha'    => [$umbral, 0.0],
        ];

        $leyenda = [];
        foreach ($puntos as $esquina => [$x, $y]) {
            $nombre = $cuadranteDe($x, $y);
            $leyenda[$esquina] = ['nombre' => $nombre, 'color' => $colores[$esquina], 'actual' => $nombre === $actual];
        }

        return $leyenda;
    }

    /** @return list<array{texto: string, color: string}> las tres franjas del medidor */
    private static function bandasVtt(): array
    {
        $media = VocacionTuristicaTerritorio::UMBRAL_MEDIA;
        $alta  = VocacionTuristicaTerritorio::UMBRAL_ALTA;

        // Los valores se pintan con dos decimales: el último de «Mediana» es
        // el anterior al corte de «Alta» en esa precisión.
        return [
            ['texto' => 'Baja < ' . self::dos($media), 'color' => GraficosFicha::COLORES_VTT['baja']],
            ['texto' => 'Mediana ' . self::dos($media) . '–' . self::dos($alta - 0.01), 'color' => GraficosFicha::COLORES_VTT['mediana']],
            ['texto' => 'Alta ≥ ' . self::dos($alta), 'color' => GraficosFicha::COLORES_VTT['alta']],
        ];
    }
}
