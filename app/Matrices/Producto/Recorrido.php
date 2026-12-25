<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

/** Customer journey map: la media de cada etapa dice cuánto hay que mejorarla. */
final class Recorrido extends Escala
{
    public const NIVELES = [
        1 => 'Insatisfactorio', 2 => 'Poco insatisfactorio', 3 => 'Neutral', 4 => 'Satisfactorio', 5 => 'Muy satisfactorio',
    ];

    /** Los rangos del Excel: media de la escala (3) y media más una desviación (4,414). */
    public const CORTE_MEDIO = 3.0;
    public const CORTE_ALTO  = 4.42;

    protected function calcular(array $respuestas): array
    {
        $parte  = $this->partes['recorrido'];
        $medias = $this->medias($parte, $respuestas);
        $global = array_sum($medias) / count($medias);

        $filas = [];
        foreach ($parte['categorias'] as $clave => $categoria) {
            [$nivel, $mejora] = self::nivel($medias[$clave]);
            $filas[] = [$categoria['nombre'], self::dos($medias[$clave]), $nivel, $mejora];
        }

        $peor = array_keys($medias, min($medias), true)[0];

        return [new Bloque(
            titulo:      $parte['nombre'],
            veredicto:   new Veredicto(
                self::dos($global) . ' / 5',
                'Satisfacción ' . mb_strtolower(self::nivel($global)[0]),
                self::nivel($global)[2]
            ),
            columnas:    ['Etapa', 'Media (1–5)', 'Satisfacción', 'Necesidad de mejora'],
            filas:       $filas,
            barras:      $this->barras($parte, $medias),
            explicacion: "La etapa con más margen de mejora es «{$parte['categorias'][$peor]['nombre']}».",
            detalle:     $this->detalle($parte, $respuestas),
        )];
    }

    /** @return array{0: string, 1: string, 2: string} */
    private static function nivel(float $media): array
    {
        $media = round($media, 2);

        return match (true) {
            $media >= self::CORTE_ALTO  => ['Alta', 'Baja', 'bueno'],
            $media >= self::CORTE_MEDIO => ['Media', 'Media', 'medio'],
            default                     => ['Baja', 'Alta', 'bajo'],
        };
    }
}
