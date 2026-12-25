<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

final class Resultado
{
    /** @param list<Bloque> $bloques */
    public function __construct(public readonly array $bloques, private readonly ?Veredicto $resumen = null)
    {
    }

    /**
     * Lo que cabe en la fila de la matriz. Con varias hojas van todas las
     * cifras y ninguna lectura: el instrumento no define una nota conjunta.
     */
    public function resumen(): Veredicto
    {
        if ($this->resumen !== null) {
            return $this->resumen;
        }

        $conVeredicto = array_values(array_filter($this->bloques, fn(Bloque $b) => ($b->veredicto?->tono ?? 'neutro') !== 'neutro'));
        $principales  = $conVeredicto ?: array_slice($this->bloques, 0, 1);

        if (count($principales) === 1) {
            return $principales[0]->veredicto;
        }

        return new Veredicto(
            implode(' · ', array_map(fn(Bloque $b) => "{$b->titulo} {$b->veredicto->cifra}", $principales)),
            null,
            'neutro'
        );
    }
}
