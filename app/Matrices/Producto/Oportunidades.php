<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

final class Oportunidades extends Formulario
{
    private const IMPACTO = [3 => 'Impacto significativo', 2 => 'Impacto moderado', 1 => 'Impacto mínimo'];

    private const PROBABILIDAD = [
        3 => 'Muy probable (más del 70 %)', 2 => 'Probabilidad moderada (30 % a 70 %)', 1 => 'Poco probable (menos del 30 %)',
    ];

    /** [impacto][probabilidad]. No sale del producto: 3 × 1 y 1 × 3 no se llaman igual. */
    public const RESULTADOS = [
        3 => [3 => 'Oportunidad prioritaria', 2 => 'Oportunidad significativa', 1 => 'Oportunidad latente'],
        2 => [3 => 'Oportunidad fácil de implementar', 2 => 'Oportunidad viable', 1 => 'Oportunidad limitada'],
        1 => [3 => 'Oportunidad menor', 2 => 'Oportunidad no priorizada', 1 => 'Oportunidad descartada'],
    ];

    public function tamano(): string
    {
        return 'Hasta 12 oportunidades';
    }

    public function secciones(): array
    {
        return ['oportunidades' => [
            'tipo'   => 'tabla',
            'titulo' => 'Oportunidades',
            'ayuda'  => 'El impacto es cuánto cambiaría el proyecto; la probabilidad, cuánto se espera que ocurra.',
            'fila'   => 'Oportunidad',
            'maximo' => 12,
            'campos' => [
                'nombre'       => ['etiqueta' => 'Oportunidad', 'tipo' => 'texto'],
                'descripcion'  => ['etiqueta' => 'Descripción', 'tipo' => 'parrafo'],
                'impacto'      => ['etiqueta' => 'Impacto', 'tipo' => 'opcion', 'opciones' => self::IMPACTO],
                'probabilidad' => ['etiqueta' => 'Probabilidad', 'tipo' => 'opcion', 'opciones' => self::PROBABILIDAD],
                'observacion'  => ['etiqueta' => 'Observación', 'tipo' => 'parrafo', 'opcional' => true],
            ],
        ]];
    }

    protected function calcular(array $respuestas): array
    {
        $filas = array_map(fn(array $o) => [
            'prioridad' => $o['impacto'] * $o['probabilidad'],
            'celdas'    => [
                $o['nombre'], $o['descripcion'], (string) $o['impacto'], (string) $o['probabilidad'],
                (string) ($o['impacto'] * $o['probabilidad']),
                self::RESULTADOS[$o['impacto']][$o['probabilidad']],
                $o['observacion'] ?? '—',
            ],
        ], $respuestas['oportunidades']);

        usort($filas, fn(array $a, array $b) => $b['prioridad'] <=> $a['prioridad']);

        $n            = count($filas);
        $prioritarias = count(array_filter($filas, fn(array $f) => $f['prioridad'] === 9));

        return [new Bloque(
            titulo:    'Oportunidades',
            veredicto: new Veredicto(
                $n . ($n === 1 ? ' oportunidad' : ' oportunidades'),
                match ($prioritarias) {
                    0       => 'Ninguna prioritaria',
                    1       => '1 prioritaria',
                    default => "{$prioritarias} prioritarias",
                },
                'neutro'
            ),
            columnas:  ['Oportunidad', 'Descripción', 'Impacto', 'Probabilidad', 'Prioridad', 'Resultado', 'Observación'],
            filas:     array_column($filas, 'celdas'),
        )];
    }
}
