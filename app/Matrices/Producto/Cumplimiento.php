<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

/** Un porcentaje de cumplimiento por hoja: total ponderado entre el máximo de la escala. */
class Cumplimiento extends Escala
{
    /** Los Excel no dicen qué porcentaje es bueno: son los cortes de Percepción. */
    public const CORTE_ALTO  = 70.0;
    public const CORTE_MEDIO = 40.0;

    protected function calcular(array $respuestas): array
    {
        return array_values(array_map(function (array $parte) use ($respuestas) {
            $medias     = $this->medias($parte, $respuestas);
            $proporcion = $this->ponderado($parte, $medias) / $this->maximo();

            return new Bloque(
                titulo:      $parte['nombre'],
                veredicto:   $this->lectura($proporcion),
                columnas:    self::COLUMNAS_PONDERADAS,
                filas:       $this->tablaPonderada($parte, $medias),
                barras:      $this->barras($parte, $medias, enPorcentaje: true),
                explicacion: $this->explicacion($parte, $proporcion),
                detalle:     $this->detalle($parte, $respuestas),
            );
        }, $this->partes));
    }

    protected function lectura(float $proporcion): Veredicto
    {
        // Se clasifica lo que se enseña: con un decimal.
        $pct = round($proporcion * 100, 1);

        [$lectura, $tono] = match (true) {
            $pct >= self::CORTE_ALTO  => ['Cumplimiento alto', 'bueno'],
            $pct >= self::CORTE_MEDIO => ['Cumplimiento medio', 'medio'],
            default                   => ['Cumplimiento bajo', 'bajo'],
        };

        return new Veredicto(self::porcentaje($proporcion), $lectura, $tono);
    }

    protected function explicacion(array $parte, float $proporcion): ?string
    {
        return null;
    }
}
