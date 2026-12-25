<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

final class Ansoff extends Formulario
{
    private const NOVEDAD = ['existente' => 'Existente', 'nuevo' => 'Nuevo'];

    public const CUADRANTES = [
        'existente' => ['existente' => 'Penetración de mercado', 'nuevo' => 'Desarrollo de producto'],
        'nuevo'     => ['existente' => 'Desarrollo de mercado', 'nuevo' => 'Diversificación'],
    ];

    public function tamano(): string
    {
        return 'Hasta 21 productos';
    }

    public function secciones(): array
    {
        return ['productos' => [
            'tipo'   => 'tabla',
            'titulo' => 'Productos',
            'ayuda'  => 'Una fila por producto: a qué mercado va y si ya lo ofreces.',
            'fila'   => 'Producto',
            'maximo' => 21,
            'campos' => [
                'nombre'      => ['etiqueta' => 'Producto o servicio', 'tipo' => 'texto'],
                'expectativa' => ['etiqueta' => 'Expectativa de satisfacción', 'tipo' => 'opcion',
                    'opciones' => ['indefinida' => 'Indefinida', 'moderada' => 'Moderada', 'fuerte' => 'Fuerte']],
                'mercado'     => ['etiqueta' => 'Situación del mercado', 'tipo' => 'opcion', 'opciones' => self::NOVEDAD],
                'producto'    => ['etiqueta' => 'Situación del producto', 'tipo' => 'opcion', 'opciones' => self::NOVEDAD],
            ],
        ]];
    }

    protected function calcular(array $respuestas): array
    {
        $opciones = $this->secciones()['productos']['campos']['expectativa']['opciones'];
        $cuantos  = array_fill_keys(array_merge(...array_map('array_values', array_values(self::CUADRANTES))), 0);
        $filas    = [];

        foreach ($respuestas['productos'] as $p) {
            $cuadrante = self::CUADRANTES[$p['mercado']][$p['producto']];
            $cuantos[$cuadrante]++;
            $filas[] = [
                $p['nombre'], $opciones[$p['expectativa']],
                self::NOVEDAD[$p['mercado']], self::NOVEDAD[$p['producto']], $cuadrante,
            ];
        }

        $n         = count($filas);
        $frecuente = array_keys($cuantos, max($cuantos), true);

        return [new Bloque(
            titulo:    'Matriz de Ansoff',
            veredicto: new Veredicto(
                $n . ($n === 1 ? ' producto' : ' productos'),
                (count($frecuente) > 1 ? 'Predominan ' : 'Predomina ') . mb_strtolower(self::enumerar($frecuente)),
                'neutro'
            ),
            columnas:  ['Producto', 'Expectativa de satisfacción', 'Mercado', 'Producto', 'Cuadrante'],
            filas:     $filas,
            barras:    array_map(fn(string $cuadrante, int $c) => [
                'nombre' => $cuadrante, 'proporcion' => $c / $n, 'texto' => self::pct($c / $n),
            ], array_keys($cuantos), $cuantos),
        )];
    }
}
