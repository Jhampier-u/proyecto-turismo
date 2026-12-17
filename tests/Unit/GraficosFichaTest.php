<?php

namespace Tests\Unit;

use App\Servicios\GraficosFicha;
use PHPUnit\Framework\TestCase;

/**
 * dompdf no dibuja <svg> en bruto ni ejecuta Chart.js: los gráficos de la
 * ficha son SVG generados aquí e incrustados como data URI.
 */
class GraficosFichaTest extends TestCase
{
    public function test_el_medidor_situa_la_marca_en_proporcion_a_la_escala(): void
    {
        $svg = GraficosFicha::medidorVtt(1.5);

        // 1.5 de 3 sobre 300 px de ancho: la marca va en x = 150.
        $this->assertStringContainsString('<line x1="150.0" y1="0" x2="150.0" y2="40"', $svg);
        $this->assertStringStartsWith('<svg', $svg);
    }

    public function test_el_medidor_no_se_sale_de_la_escala(): void
    {
        $this->assertStringContainsString('x1="300.0"', GraficosFicha::medidorVtt(3.4));
        $this->assertStringContainsString('x1="0.0"', GraficosFicha::medidorVtt(-1));
    }

    public function test_las_franjas_del_medidor_salen_de_los_umbrales_de_la_vocacion(): void
    {
        $svg = GraficosFicha::medidorVtt(1.0);

        // Cortes 1.1 y 2.1 sobre 300 px: 110 / 100 / 90.
        $this->assertStringContainsString('<rect x="0.0" y="8" width="110.0"', $svg);
        $this->assertStringContainsString('<rect x="110.0" y="8" width="100.0"', $svg);
        $this->assertStringContainsString('<rect x="210.0" y="8" width="90.0"', $svg);
    }

    public function test_el_plano_situa_el_punto_con_y_hacia_arriba(): void
    {
        $svg = GraficosFicha::plano(1.5, 0.5, GraficosFicha::COLORES_POTENCIALIDAD, 1.0);

        // Escala 0–2 sobre 200 px: x = 150; y = 200 - 50 = 150.
        $this->assertStringContainsString('<circle cx="150.0" cy="150.0"', $svg);
    }

    public function test_el_plano_pinta_cada_cuadrante_donde_lo_pinta_la_pantalla_de_potencialidad(): void
    {
        $svg = GraficosFicha::plano(1.0, 1.0, GraficosFicha::COLORES_POTENCIALIDAD, 1.0);

        // Eje x = FN, eje y = FX, y hacia arriba (en SVG, arriba es y = 0).
        $this->assertStringContainsString('<rect x="0.0" y="0.0" width="100.0" height="100.0" fill="#bfdbfe"/>', $svg);   // exógeno: FN bajo, FX alto
        $this->assertStringContainsString('<rect x="100.0" y="0.0" width="100.0" height="100.0" fill="#bbf7d0"/>', $svg); // alto
        $this->assertStringContainsString('<rect x="0.0" y="100.0" width="100.0" height="100.0" fill="#fecaca"/>', $svg); // bajo
        $this->assertStringContainsString('<rect x="100.0" y="100.0" width="100.0" height="100.0" fill="#fef08a"/>', $svg); // endógeno
    }

    public function test_el_plano_de_valoracion_cambia_amarillo_y_azul(): void
    {
        $svg = GraficosFicha::plano(1.0, 1.0, GraficosFicha::COLORES_VALORACION, 1.0);

        // Eje x = CT, eje y = UC: arriba-izquierda (UC alto, CT bajo) es amarillo.
        $this->assertStringContainsString('<rect x="0.0" y="0.0" width="100.0" height="100.0" fill="#fef08a"/>', $svg);
        $this->assertStringContainsString('<rect x="100.0" y="100.0" width="100.0" height="100.0" fill="#bfdbfe"/>', $svg);
    }

    public function test_los_colores_del_plano_son_obligatorios(): void
    {
        // Sin valor por defecto: Valoración llamó una vez sin colores y salió
        // con los de Potencialidad, amarillo y azul cambiados de sitio.
        $colores = (new \ReflectionMethod(GraficosFicha::class, 'plano'))->getParameters()[2];

        $this->assertSame('colores', $colores->getName());
        $this->assertFalse($colores->isOptional());
    }

    public function test_el_corte_del_plano_es_obligatorio(): void
    {
        // Igual que los colores: el corte lo pone cada matriz con su constante,
        // y un 1.0 por defecto podía separarse de ella sin avisar.
        $umbral = (new \ReflectionMethod(GraficosFicha::class, 'plano'))->getParameters()[3];

        $this->assertSame('umbral', $umbral->getName());
        $this->assertFalse($umbral->isOptional());
    }

    public function test_el_corte_dibujado_sigue_al_umbral(): void
    {
        // Corte en 0.5 sobre la escala 0–2 de 200 px: el primer cuadrante
        // mide 50 px de lado.
        $svg = GraficosFicha::plano(1.0, 1.0, GraficosFicha::COLORES_POTENCIALIDAD, 0.5);

        $this->assertStringContainsString('width="50.0" height="50.0"', $svg);
    }

    public function test_data_uri(): void
    {
        $uri = GraficosFicha::dataUri('<svg></svg>');

        $this->assertSame('data:image/svg+xml;base64,' . base64_encode('<svg></svg>'), $uri);
    }
}
