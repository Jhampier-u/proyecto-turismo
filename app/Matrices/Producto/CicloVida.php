<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

/** La etapa con la media más alta es la del destino; en un empate, la primera. */
final class CicloVida extends Escala
{
    public const NIVELES = [1 => 'Muy bajo', 2 => 'Bajo', 3 => 'Medio', 4 => 'Alto', 5 => 'Muy alto'];

    /** La fórmula del Excel no contempla «Declive»: su lectura es nuestra. */
    public const LECTURAS = [
        'Exploración'      => ['Destino emergente', 'medio'],
        'Implicación'      => ['Destino en desarrollo inicial', 'medio'],
        'Desarrollo'       => ['Destino en crecimiento acelerado', 'bueno'],
        'Consolidación'    => ['Destino consolidado', 'bueno'],
        'Estancamiento'    => ['Destino en riesgo de declive', 'bajo'],
        'Rejuvenecimiento' => ['Destino en proceso de transformación', 'medio'],
        'Declive'          => ['Destino en declive', 'bajo'],
    ];

    protected function calcular(array $respuestas): array
    {
        $parte   = $this->partes['ciclo_vida'];
        $medias  = $this->medias($parte, $respuestas);
        $maxima  = max($medias);
        $etapas  = array_map(fn(string $c) => $parte['categorias'][$c]['nombre'], array_keys($medias, $maxima, true));
        $etapa   = $etapas[0];

        [$lectura, $tono] = self::LECTURAS[$etapa];

        return [new Bloque(
            titulo:      $parte['nombre'],
            veredicto:   new Veredicto("{$etapa} · " . self::dos($maxima) . ' / 5', $lectura, $tono),
            columnas:    ['Etapa', 'Media (1–5)'],
            filas:       array_values(array_map(
                fn(array $categoria, float $media) => [$categoria['nombre'], self::dos($media)],
                $parte['categorias'], $medias
            )),
            barras:      $this->barras($parte, $medias),
            explicacion: count($etapas) > 1
                ? 'Empatan ' . implode(', ', array_slice($etapas, 0, -1)) . ' y ' . end($etapas) . ': el instrumento toma la primera.'
                : null,
            detalle:     $this->detalle($parte, $respuestas),
        )];
    }
}
