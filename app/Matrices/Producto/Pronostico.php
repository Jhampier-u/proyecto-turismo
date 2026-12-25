<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

/** Pronóstico de demanda por tendencias históricas: doce meses de cinco años seguidos. */
final class Pronostico extends Formulario
{
    public const MESES = [
        'ene' => 'Enero', 'feb' => 'Febrero', 'mar' => 'Marzo', 'abr' => 'Abril', 'may' => 'Mayo', 'jun' => 'Junio',
        'jul' => 'Julio', 'ago' => 'Agosto', 'sep' => 'Septiembre', 'oct' => 'Octubre', 'nov' => 'Noviembre', 'dic' => 'Diciembre',
    ];

    private const ANIOS = ['a1' => 'Año 1', 'a2' => 'Año 2', 'a3' => 'Año 3', 'a4' => 'Año 4', 'a5' => 'Año 5'];

    public function tamano(): string
    {
        return 'Doce meses de cinco años';
    }

    public function secciones(): array
    {
        return [
            'datos' => ['tipo' => 'campos', 'titulo' => 'Establecimiento', 'campos' => [
                'nombre'     => ['etiqueta' => 'Establecimiento o servicio', 'tipo' => 'texto'],
                'primer_ano' => ['etiqueta' => 'Primer año de los datos', 'tipo' => 'numero', 'entero' => true, 'min' => 1950, 'max' => 2100, 'ayuda' => 'El Año 1 de la tabla. Los otros cuatro son los siguientes.'],
                'capacidad'  => ['etiqueta' => 'Capacidad diaria', 'tipo' => 'numero', 'min' => 1, 'ayuda' => 'Habitaciones, plazas o cupos disponibles cada día.'],
                'objetivo'   => ['etiqueta' => 'Ocupación esperada (%)', 'tipo' => 'numero', 'min' => 1, 'max' => 100, 'ayuda' => 'La que se quiere alcanzar el año del pronóstico.'],
            ]],
            'historico' => [
                'tipo'     => 'rejilla',
                'titulo'   => 'Ocupación mensual',
                'ayuda'    => 'Unidades ocupadas en cada mes, no el porcentaje. Un mes cerrado se escribe con 0.',
                'filas'    => self::MESES,
                'columnas' => self::ANIOS,
            ],
        ];
    }

    /** @return array{indices: array, medias: array, ajustadas: array, tasa: ?float, siguiente: ?float, serie: ?float} */
    public static function proyectar(array $historico): array
    {
        $anios  = array_keys(self::ANIOS);
        $medias = [];
        foreach ($anios as $a) {
            $medias[$a] = array_sum(array_column($historico, $a)) / 12;
        }

        // Cada año con su propia media: el Excel calcula el índice del cuarto
        // año con los datos del quinto.
        $indices = [];
        foreach ($historico as $mes => $fila) {
            $suma = 0.0;
            foreach ($anios as $a) {
                $suma += $medias[$a] > 0 ? $fila[$a] / $medias[$a] : 0.0;
            }
            $indices[$mes] = $suma / count($anios);
        }

        // Un mes siempre a cero no tiene estacionalidad que quitar: cuenta como cero.
        $ajustadas = [];
        foreach ($anios as $a) {
            $suma = 0.0;
            foreach ($historico as $mes => $fila) {
                $suma += $indices[$mes] > 0 ? $fila[$a] / $indices[$mes] : 0.0;
            }
            $ajustadas[$a] = $suma / 12;
        }

        $tasa = $ajustadas['a1'] > 0 ? ($ajustadas['a5'] / $ajustadas['a1']) ** (1 / 4) - 1 : null;

        return [
            'indices'   => $indices,
            'medias'    => $medias,
            'ajustadas' => $ajustadas,
            'tasa'      => $tasa,
            'siguiente' => $tasa === null ? null : $ajustadas['a5'] * (1 + $tasa),
            'serie'     => $tasa === null ? null : array_sum($medias) / count($medias) * (1 + $tasa),
        ];
    }

    protected function calcular(array $respuestas): array
    {
        $datos     = $respuestas['datos'];
        $p         = self::proyectar($respuestas['historico']);
        $siguiente = $datos['primer_ano'] + 5;
        $mensual   = $datos['capacidad'] * 365 / 12;
        $meta      = $mensual * $datos['objetivo'] / 100;

        $anios = [];
        $i     = 0;
        foreach (array_keys(self::ANIOS) as $a) {
            $anios[] = [
                (string) ($datos['primer_ano'] + $i++),
                self::cantidad($p['medias'][$a] * 12),
                self::cantidad($p['medias'][$a], 1),
                self::pct($p['medias'][$a] / $mensual),
                self::cantidad($p['ajustadas'][$a], 1),
            ];
        }

        $meses = [];
        foreach (self::MESES as $mes => $nombre) {
            $meses[] = [
                $nombre,
                self::dos($p['indices'][$mes]),
                $p['siguiente'] === null ? '—' : self::cantidad($p['siguiente'] * $p['indices'][$mes]),
                self::cantidad($meta * $p['indices'][$mes]),
            ];
        }

        $mayor  = max($p['indices']) ?: 1;
        $barras = [];
        foreach (self::MESES as $mes => $nombre) {
            $barras[] = ['nombre' => $nombre, 'proporcion' => $p['indices'][$mes] / $mayor, 'texto' => self::dos($p['indices'][$mes])];
        }

        $sinTasa = 'El primer año no tiene ocupación, así que no se puede calcular una tasa de crecimiento.';

        return [
            new Bloque(
                titulo:      "Pronóstico {$siguiente}",
                veredicto:   $p['tasa'] === null
                    ? new Veredicto('Sin tendencia', null, 'neutro')
                    : new Veredicto(
                        self::cantidad($p['siguiente']) . ' al mes',
                        'Tendencia de ' . ($p['tasa'] >= 0 ? '+' : '−') . self::pct(abs($p['tasa'])) . ' al año',
                        'neutro'
                    ),
                columnas:    ['Método', 'Ocupación media al mes', 'Sobre la capacidad'],
                filas:       array_map(fn(array $f) => [
                    $f[0],
                    $f[1] === null ? '—' : self::cantidad($f[1], 1),
                    $f[1] === null ? '—' : self::pct($f[1] / $mensual),
                ], [
                    ['a) Crecimiento sobre el último año', $p['siguiente']],
                    ['b) Crecimiento sobre la media de la serie', $p['serie']],
                    ['c) Objetivo de ocupación', $meta],
                ]),
                explicacion: $p['tasa'] === null ? $sinTasa : null,
            ),
            new Bloque(
                titulo:    'Histórico',
                veredicto: new Veredicto('5 años', null, 'neutro'),
                columnas:  ['Año', 'Total', 'Media mensual', 'Ocupación', 'Media sin estacionalidad'],
                filas:     $anios,
            ),
            new Bloque(
                titulo:      "Meses de {$siguiente}",
                veredicto:   new Veredicto('12 meses', null, 'neutro'),
                columnas:    ['Mes', 'Índice de estacionalidad', 'Con la tendencia (a)', 'Con el objetivo (c)'],
                filas:       $meses,
                barras:      $barras,
                explicacion: 'Un índice mayor que 1 es un mes por encima de la media del año.',
            ),
        ];
    }
}
