<?php

namespace App\Servicios;

use App\Models\VocacionTuristicaTerritorio;

/**
 * Los gráficos de la ficha PDF, como SVG sencillo (rectángulos, líneas,
 * círculos: lo que php-svg-lib, el motor SVG de dompdf, dibuja bien).
 * dompdf no admite <svg> en línea: la plantilla los mete con dataUri().
 */
final class GraficosFicha
{
    /**
     * Colores de los cuadrantes de Potencialidad (x = FN, y = FX): el
     * endógeno (FN alto, FX bajo) va abajo-derecha en amarillo y el exógeno
     * (FN bajo, FX alto) arriba-izquierda en azul, como en su pantalla.
     */
    public const COLORES_POTENCIALIDAD = [
        'arriba_izquierda' => '#bfdbfe',
        'arriba_derecha'   => '#bbf7d0',
        'abajo_izquierda'  => '#fecaca',
        'abajo_derecha'    => '#fef08a',
    ];

    /**
     * Colores de Valoración Territorial (x = CT, y = UC): aquí es al revés
     * que en Potencialidad. UC alto y CT bajo (arriba-izquierda) es amarillo;
     * CT alto y UC bajo (abajo-derecha) es azul, como en su pantalla.
     */
    public const COLORES_VALORACION = [
        'arriba_izquierda' => '#fef08a',
        'arriba_derecha'   => '#bbf7d0',
        'abajo_izquierda'  => '#fecaca',
        'abajo_derecha'    => '#bfdbfe',
    ];

    /**
     * Colores de las tres franjas del medidor del VTT. Constante para que la
     * leyenda de la ficha pinte las mismas muestras que la barra.
     */
    public const COLORES_VTT = [
        'baja'    => '#fca5a5',
        'mediana' => '#fcd34d',
        'alta'    => '#86efac',
    ];

    /** Barra 0–3 con las tres franjas de la vocación y una marca en el valor. */
    public static function medidorVtt(float $vtt): string
    {
        $ancho = 300.0;
        $x     = self::px(max(0.0, min(3.0, $vtt)) / 3 * $ancho);

        // Franjas en los cortes de la vocación (sin copiar los umbrales).
        $media = VocacionTuristicaTerritorio::UMBRAL_MEDIA / 3 * $ancho;
        $alta  = VocacionTuristicaTerritorio::UMBRAL_ALTA / 3 * $ancho;

        return '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="40" viewBox="0 0 300 40">'
            . '<rect x="0.0" y="8" width="' . self::px($media) . '" height="24" fill="' . self::COLORES_VTT['baja'] . '"/>'
            . '<rect x="' . self::px($media) . '" y="8" width="' . self::px($alta - $media) . '" height="24" fill="' . self::COLORES_VTT['mediana'] . '"/>'
            . '<rect x="' . self::px($alta) . '" y="8" width="' . self::px($ancho - $alta) . '" height="24" fill="' . self::COLORES_VTT['alta'] . '"/>'
            . '<line x1="' . $x . '" y1="0" x2="' . $x . '" y2="40" stroke="#111827" stroke-width="4"/>'
            . '</svg>';
    }

    /**
     * Plano de cuadrantes 0–$max en los dos ejes, cortado en $umbral, con el
     * punto (x, y). La y crece hacia arriba (en SVG, arriba es y = 0).
     * $colores es COLORES_POTENCIALIDAD o COLORES_VALORACION: cada matriz
     * pinta sus cuadrantes a su manera. Es obligatorio a propósito: con un
     * valor por defecto, el plano de Valoración salía con los colores de
     * Potencialidad sin que nada avisara. $umbral también es obligatorio por
     * lo mismo: con 1.0 por defecto, el corte dibujado podía separarse del de
     * la matriz (y del de la leyenda de al lado) sin que ningún test fallara.
     *
     * @param array{arriba_izquierda:string, arriba_derecha:string, abajo_izquierda:string, abajo_derecha:string} $colores
     */
    public static function plano(
        float $x,
        float $y,
        array $colores,
        float $umbral,
        float $max = 2.0,
    ): string {
        $lado  = 200.0;
        $corte = $umbral / $max * $lado;
        $resto = $lado - $corte;
        $cx    = max(0.0, min($max, $x)) / $max * $lado;
        $cy    = $lado - max(0.0, min($max, $y)) / $max * $lado;

        return '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200">'
            . self::rect(0, 0, $corte, $corte, $colores['arriba_izquierda'])
            . self::rect($corte, 0, $resto, $corte, $colores['arriba_derecha'])
            . self::rect(0, $corte, $corte, $resto, $colores['abajo_izquierda'])
            . self::rect($corte, $corte, $resto, $resto, $colores['abajo_derecha'])
            . '<circle cx="' . self::px($cx) . '" cy="' . self::px($cy) . '" r="7" fill="#4338ca"/>'
            . '</svg>';
    }

    public static function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    private static function rect(float $x, float $y, float $ancho, float $alto, string $color): string
    {
        return '<rect x="' . self::px($x) . '" y="' . self::px($y)
            . '" width="' . self::px($ancho) . '" height="' . self::px($alto)
            . '" fill="' . $color . '"/>';
    }

    private static function px(float $valor): string
    {
        return number_format($valor, 1, '.', '');
    }
}
