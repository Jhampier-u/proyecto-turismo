<?php

namespace Tests\Feature;

use App\Matrices\Glosario;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AyudaTest extends TestCase
{
    /** Vista => términos que explica, con repeticiones. */
    private const COLOCACION = [
        'frecuentacion/form'                       => ['DET'],
        'frecuentacion/index'                      => ['ST', 'DET'],
        'frecuentacion/resultados'                 => ['ST', 'DET', 'ÍETP', 'ÍEFT'],
        'evaluacion_concentracion/ponderacion'     => ['Sia', 'Pi', 'ICT'],
        'involucrados/resultados'                  => ['normalizado', 'tipo de Mitchell'],
        'evaluacion_potencialidad/ponderacion'     => ['FN', 'FX', 'FN', 'FX'],
        'evaluacion_valoracion_territorial/form'   => ['CT', 'UC'],
        'evaluacion_valoracion_territorial/ponderacion' => ['CT', 'UC'],
    ];

    public function test_cada_termino_esta_donde_aparece_y_ninguno_sobra(): void
    {
        $usados = [];

        foreach (self::COLOCACION as $vista => $esperados) {
            preg_match_all(
                '/<x-ayuda termino="([^"]+)"/',
                file_get_contents(resource_path("views/operativo/{$vista}.blade.php")),
                $m
            );

            $this->assertSame($esperados, $m[1], $vista);
            $usados = array_merge($usados, $m[1]);
        }

        $this->assertEqualsCanonicalizing(
            array_keys(Glosario::TERMINOS),
            array_values(array_unique($usados)),
            'Un término del glosario que no se enseña en ninguna pantalla es texto muerto.'
        );
    }

    public function test_el_boton_no_envia_el_formulario_y_remite_a_su_explicacion(): void
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . Blade::render('<x-ayuda termino="DET" /><x-ayuda termino="DET" />'));
        $xpath = new \DOMXPath($dom);
        $botones = $xpath->query('//button');
        $this->assertSame(2, $botones->length);

        $ids = [];

        foreach ($botones as $boton) {
            // Sin type, un <button> dentro de un <form> lo envía.
            $this->assertSame('button', $boton->getAttribute('type'));
            $this->assertSame('Qué es DET', $boton->getAttribute('aria-label'));

            $ids[] = $id = $boton->getAttribute('aria-describedby');
            $this->assertSame(Glosario::explica('DET'), trim($xpath->query("//*[@id='{$id}']")->item(0)->textContent));
        }

        $this->assertNotSame($ids[0], $ids[1], 'Dos ayudas del mismo término no pueden compartir id.');
    }

    /**
     * Alpine reemplaza el atributo style entero al enlazar una cadena: en el
     * mismo elemento que x-show le quitaría el display:none.
     */
    public function test_x_show_y_el_estilo_enlazado_no_comparten_elemento(): void
    {
        preg_match_all('/<span\b[^>]*>/s', Blade::render('<x-ayuda termino="DET" />'), $m);

        $conShow   = array_keys(preg_grep('/\sx-show=/', $m[0]));
        $conEstilo = array_keys(preg_grep('/\s(x-bind)?:style=/', $m[0]));

        // Uno de cada: si faltara alguno, «no coinciden» se cumpliría solo.
        $this->assertCount(1, $conShow);
        $this->assertCount(1, $conEstilo);
        $this->assertNotSame($conShow, $conEstilo);
    }

    /**
     * El «?» vive dentro de la cabecera, y su nombre se sumaría al de la
     * columna: «Sia Qué es Sia». Cabeceras y títulos dicen el suyo aparte.
     */
    public function test_las_cabeceras_con_ayuda_conservan_su_nombre(): void
    {
        $miradas = 0;

        foreach (array_keys(self::COLOCACION) as $vista) {
            $blade = file_get_contents(resource_path("views/operativo/{$vista}.blade.php"));
            preg_match_all('/<(th|h[1-6])\b([^>]*)>(?:(?!<\/\1>).)*<x-ayuda/s', $blade, $m);

            foreach ($m[2] as $atributos) {
                $miradas++;
                $this->assertMatchesRegularExpression('/\baria-label="[^"]+"/', $atributos, $vista);
            }
        }

        // 8 cabeceras de columna y 5 títulos.
        $this->assertSame(13, $miradas);
    }

    /** «Dos líneas»: más largo y nadie lo lee. */
    public function test_las_explicaciones_son_cortas(): void
    {
        foreach (Glosario::TERMINOS as $termino => $texto) {
            $this->assertLessThanOrEqual(150, mb_strlen($texto), $termino);
        }
    }

    public function test_un_termino_que_no_existe_revienta(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Glosario::explica('XYZ');
    }

    public function test_el_comportamiento_esta_registrado_antes_de_arrancar_alpine(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $registro = strpos($js, "Alpine.data('ayuda'");
        $this->assertNotFalse($registro);
        $this->assertLessThan(strpos($js, 'Alpine.start()'), $registro);
    }
}
