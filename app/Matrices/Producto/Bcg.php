<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

final class Bcg extends Formulario
{
    public const CRECIMIENTO_ALTO   = 0.10;
    public const PARTICIPACION_ALTA = 1.0;

    public const ESTRATEGIAS = [
        'Estrella' => 'Invertir o crecer',
        'Enigma'   => 'Analizar o invertir selectivamente',
        'Vaca'     => 'Mantener o cosechar',
        'Perro'    => 'Reducir o eliminar',
    ];

    public function tamano(): string
    {
        return 'Hasta 15 productos';
    }

    public function secciones(): array
    {
        return ['productos' => [
            'tipo'   => 'tabla',
            'titulo' => 'Productos',
            'ayuda'  => 'Una fila por producto o servicio. Usa siempre la misma moneda y el mismo periodo.',
            'fila'   => 'Producto',
            'maximo' => 15,
            'campos' => [
                'nombre'          => ['etiqueta' => 'Producto o servicio', 'tipo' => 'texto'],
                'propias'         => ['etiqueta' => 'Ventas propias', 'tipo' => 'numero'],
                'lider'           => ['etiqueta' => 'Ventas del líder', 'tipo' => 'numero', 'min' => 0.01],
                'sector_actual'   => ['etiqueta' => 'Ventas del sector, año actual', 'tipo' => 'numero'],
                'sector_anterior' => ['etiqueta' => 'Ventas del sector, año anterior', 'tipo' => 'numero', 'min' => 0.01],
            ],
        ]];
    }

    public static function clasificar(float $crecimiento, float $participacion): string
    {
        return $crecimiento > self::CRECIMIENTO_ALTO
            ? ($participacion > self::PARTICIPACION_ALTA ? 'Estrella' : 'Enigma')
            : ($participacion > self::PARTICIPACION_ALTA ? 'Vaca' : 'Perro');
    }

    protected function calcular(array $respuestas): array
    {
        $total   = array_sum(array_column($respuestas['productos'], 'propias'));
        $cuantos = array_fill_keys(array_keys(self::ESTRATEGIAS), 0);
        $filas   = [];

        foreach ($respuestas['productos'] as $p) {
            $crecimiento   = ($p['sector_actual'] - $p['sector_anterior']) / $p['sector_anterior'];
            $participacion = $p['propias'] / $p['lider'];
            $clase         = self::clasificar($crecimiento, $participacion);
            $cuantos[$clase]++;

            $filas[] = [
                $p['nombre'],
                $total > 0 ? self::pct($p['propias'] / $total) : '—',
                self::pct($crecimiento),
                self::dos($participacion),
                $clase,
                self::ESTRATEGIAS[$clase],
            ];
        }

        $n = count($filas);

        return [new Bloque(
            titulo:      'Matriz BCG',
            veredicto:   new Veredicto($n . ($n === 1 ? ' producto' : ' productos'), self::reparto($cuantos), 'neutro'),
            columnas:    ['Producto', 'Peso en ventas', 'Crecimiento del sector', 'Participación relativa', 'Clasificación', 'Estrategia'],
            filas:       $filas,
            barras:      array_map(fn(string $clase, int $c) => [
                'nombre' => $clase, 'proporcion' => $c / $n, 'texto' => (string) $c,
            ], array_keys($cuantos), $cuantos),
            explicacion: 'Crecimiento alto: más del 10 %. Participación alta: más de 1, es decir, se vende más que el líder.',
        )];
    }

    private static function reparto(array $cuantos): string
    {
        $plurales = ['Estrella' => 'estrellas', 'Enigma' => 'enigmas', 'Vaca' => 'vacas', 'Perro' => 'perros'];
        $partes   = [];

        foreach (array_filter($cuantos) as $clase => $c) {
            $partes[] = $c . ' ' . ($c === 1 ? mb_strtolower($clase) : $plurales[$clase]);
        }

        return implode(', ', $partes);
    }
}
