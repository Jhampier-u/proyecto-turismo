<?php

namespace App\Servicios;

use InvalidArgumentException;

/**
 * El resultado de una matriz ya leído: lo que se enseña en la tarjeta
 * Diagnóstico, en las filas de la página de la zona y en la ficha PDF.
 */
final class Veredicto
{
    public const TONOS = ['bueno', 'medio', 'bajo', 'neutro'];

    public function __construct(
        /** Texto corto ya formateado: «1.79», «2.71 / 5», «68.3 %». */
        public readonly string $cifra,
        /** La categoría del instrumento, o null si la matriz solo da cifra. */
        public readonly ?string $lectura,
        /** bueno | medio | bajo | neutro: la vista lo traduce a color. */
        public readonly string $tono,
    ) {
        if (! in_array($tono, self::TONOS, true)) {
            throw new InvalidArgumentException("Tono de veredicto desconocido: {$tono}");
        }
    }

    public function texto(): string
    {
        return $this->lectura === null ? $this->cifra : "{$this->cifra} · {$this->lectura}";
    }
}
