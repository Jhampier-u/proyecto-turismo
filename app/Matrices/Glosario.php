<?php

namespace App\Matrices;

use InvalidArgumentException;

/**
 * Las siglas y términos de los instrumentos, en dos líneas cada uno.
 *
 * El único sitio donde se redactan: <x-ayuda> los pinta y ninguna vista los
 * repite. Lo que afirman sale de Frecuentacion, ConcentracionCalculo,
 * Involucrados, Potencialidad, ValoracionTerritorial y el cálculo de
 * EvaluacionPotencialidadController; si algo cambia allí, cambia aquí.
 *
 * OJO CON «ST»: aquí es la Superficie Territorial de Frecuentación. En
 * Potencialidad la misma sigla nombra la Superestructura del Turismo, así
 * que esta ayuda no se pone allí.
 */
final class Glosario
{
    /** @var array<string, string> */
    public const TERMINOS = [
        'DET'  => 'Densidad Espacial Turística: el dato de frecuentación que se registra para cada sitio. Usa la misma unidad en todos los sitios de la zona.',
        'ST'   => 'Superficie Territorial: un solo valor para toda la zona, sin el que no hay índices. El instrumento no fija la unidad: anota siempre la misma.',
        'ÍETP' => 'Índice de frecuentación de un sitio: su DET dividida entre la Superficie Territorial (ST).',
        'ÍEFT' => 'Índice Espacial de Frecuentación Turística: la suma de los ÍETP. No tiene escala de alto o bajo: sirve para comparar una zona en el tiempo.',
        'Sia'  => 'Cuántos establecimientos tiene el sector.',
        'Pi'   => '100 entre la raíz cuadrada de Sia. Baja cuando el sector tiene más establecimientos.',
        'ICT'  => 'Índice de Concentración Turística: qué parte del total de establecimientos tiene el sector.',
        'normalizado'      => 'El grado del actor comparado con los demás: 1 es la media del conjunto. Puede cambiar si se añade o se quita un actor.',
        'tipo de Mitchell' => 'Clasifica al actor según tenga o no poder, legitimidad y urgencia. Modelo de Mitchell, Agle y Wood (1997).',
        'FN'   => 'Factores endógenos: lo que el lugar ofrece. Va de 0 a 2; desde 1 se considera alto.',
        'FX'   => 'Factores exógenos: la demanda (afluencia y marketing) y la superestructura. Va de 0 a 2; desde 1 se considera alto.',
        'CT'   => 'Contenido Territorial: servicios, sociedad, economía, cultura, naturaleza y su conservación. Va de 0 a 2.',
        'UC'   => 'Ubicación y Conectividad: vías, transporte, señalización, distancias y cercanía entre atractivos. Va de 0 a 2.',
    ];

    public static function explica(string $termino): string
    {
        return self::TERMINOS[$termino]
            ?? throw new InvalidArgumentException("«{$termino}» no está en el glosario.");
    }
}
