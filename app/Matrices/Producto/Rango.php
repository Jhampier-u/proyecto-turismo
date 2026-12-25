<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

/** Un total ponderado que cae en uno de los rangos con nombre del instrumento. */
final class Rango extends Escala
{
    /** @param list<array{desde: float, nombre: string, tono: string, texto: string}> $rangos de mayor a menor */
    public function __construct(string $clave, array $niveles, private readonly array $rangos)
    {
        parent::__construct($clave, $niveles);
    }

    protected function calcular(array $respuestas): array
    {
        $parte  = $this->partes[array_key_first($this->partes)];
        $medias = $this->medias($parte, $respuestas);
        $total  = round($this->ponderado($parte, $medias), 2);

        $rango = $this->rangos[array_key_last($this->rangos)];
        foreach ($this->rangos as $candidato) {
            if ($total >= $candidato['desde']) {
                $rango = $candidato;
                break;
            }
        }

        return [new Bloque(
            titulo:      $parte['nombre'],
            veredicto:   new Veredicto(self::dos($total) . ' / ' . $this->maximo(), $rango['nombre'], $rango['tono']),
            columnas:    self::COLUMNAS_PONDERADAS,
            filas:       $this->tablaPonderada($parte, $medias),
            barras:      $this->barras($parte, $medias),
            explicacion: $rango['texto'],
            detalle:     $this->detalle($parte, $respuestas),
        )];
    }
}
