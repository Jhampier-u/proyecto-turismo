<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

/** Media de las cinco fuerzas. Más presión es peor: el tono va al revés que la cifra. */
final class Porter extends Escala
{
    // El Excel ofrece «Sin información», pero su fórmula espera «Sin evidencia»
    // y le da un 0: con la etiqueta que ofrece, la respuesta no contaba.
    public const NIVELES = [0 => 'Sin evidencia', 1 => 'Muy bajo', 2 => 'Bajo', 3 => 'Medio', 4 => 'Alto', 5 => 'Muy alto'];

    protected function calcular(array $respuestas): array
    {
        $parte  = $this->partes['porter'];
        $medias = $this->medias($parte, $respuestas);
        $total  = round($this->ponderado($parte, $medias), 2);

        [$lectura, $tono] = match (true) {
            $total <= 2.0 => ['Baja presión competitiva', 'bueno'],
            $total <= 3.5 => ['Presión competitiva moderada', 'medio'],
            default       => ['Alta presión competitiva', 'bajo'],
        };

        return [new Bloque(
            titulo:    $parte['nombre'],
            veredicto: new Veredicto(self::dos($total) . ' / 5', $lectura, $tono),
            columnas:  ['Fuerza', 'Media (0–5)'],
            filas:     array_values(array_map(
                fn(array $categoria, float $media) => [$categoria['nombre'], self::dos($media)],
                $parte['categorias'], $medias
            )),
            barras:    $this->barras($parte, $medias),
            detalle:   $this->detalle($parte, $respuestas),
        )];
    }
}
