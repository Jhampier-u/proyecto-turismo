<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

/** Dos fases sobre 100. Cada una tiene que llegar al 50 % para darse por buena. */
final class IndicadoresSostenibilidad extends Cumplimiento
{
    public const MINIMO  = 50.0;
    public const NIVELES = [1 => 'Ninguno', 2 => 'Poco', 3 => 'Regular', 4 => 'Positivo', 5 => 'Muy positivo'];

    protected function lectura(float $proporcion): Veredicto
    {
        $supera = round($proporcion * 100, 1) >= self::MINIMO;

        return new Veredicto(
            self::porcentaje($proporcion),
            $supera ? 'Alcanza el mínimo del 50 %' : 'No alcanza el mínimo del 50 %',
            $supera ? 'bueno' : 'bajo'
        );
    }

    protected function explicacion(array $parte, float $proporcion): ?string
    {
        if ($parte === $this->partes['fase1'] && round($proporcion * 100, 1) < self::MINIMO) {
            return 'El instrumento pide superar esta fase antes de valorar la sostenibilidad: la fase dos queda como referencia.';
        }

        return null;
    }
}
