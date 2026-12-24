<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TablaDesplazableTest extends TestCase
{
    public function test_los_atributos_van_a_la_caja_de_fuera(): void
    {
        $html = (string) $this->blade('<x-tabla-desplazable class="mb-8" id="t"><table></table></x-tabla-desplazable>');

        $this->assertMatchesRegularExpression('/^\s*<div[^>]*class="relative mb-8"[^>]*id="t"/', $html);
        $this->assertStringContainsString('x-data="tablaDesplazable"', $html);
        $this->assertStringContainsString('overflow-x-auto', $html);
    }

    /** La sombra tapa la última columna: no puede comerse sus clics. */
    public function test_la_sombra_nace_oculta_y_no_recibe_clics(): void
    {
        $html = (string) $this->blade('<x-tabla-desplazable><table></table></x-tabla-desplazable>');

        $this->assertMatchesRegularExpression(
            '/<div x-show="quedaPorVer"[^>]*style="display: none"[^>]*aria-hidden="true"[^>]*pointer-events-none/s',
            $html
        );
    }

    /**
     * Una tabla suelta recorta sus columnas en el móvil o ensancha la página
     * entera, y ningún otro test lo ve. La portada pública tiene su propio CSS
     * y la ficha es un PDF.
     */
    public function test_toda_tabla_de_la_aplicacion_va_dentro(): void
    {
        $revisadas = 0;

        foreach (['admin', 'operativo'] as $carpeta) {
            foreach (File::allFiles(resource_path("views/{$carpeta}")) as $vista) {
                if ($vista->getFilename() === 'ficha-pdf.blade.php') {
                    continue;
                }

                $fuente = $vista->getContents();
                $tablas = substr_count($fuente, '<table');
                $dentro = preg_match_all('/<x-tabla-desplazable[^>]*>\s*<table/', $fuente);

                $this->assertSame($tablas, $dentro, $vista->getRelativePathname());
                $this->assertStringNotContainsString('overflow-x-auto', $fuente, $vista->getRelativePathname());
                $revisadas += $tablas;
            }
        }

        $this->assertGreaterThan(20, $revisadas);
    }
}
