<?php

namespace Tests\Feature;

use App\Models\Zona;
use Tests\TestCase;

class CabeceraZonaTest extends TestCase
{
    public function test_sin_foto_es_una_franja_baja_con_las_iniciales(): void
    {
        $html = (string) $this->blade('<x-cabecera-zona :zona="$zona" />', [
            'zona' => new Zona(['nombre' => 'Zona El Cajas']),
        ]);

        $this->assertMatchesRegularExpression('/h-14.*aria-hidden="true"[^>]*>\s*EC\s*</s', $html);
        $this->assertStringNotContainsString('h-40', $html);
    }

    public function test_con_foto_la_ensena_y_no_pone_iniciales(): void
    {
        $html = (string) $this->blade('<x-cabecera-zona :zona="$zona" />', [
            'zona' => new Zona(['nombre' => 'Zona El Cajas', 'imagen_path' => 'zonas/x.jpg']),
        ]);

        $this->assertStringContainsString('h-40', $html);
        $this->assertStringContainsString('zonas/x.jpg', $html);
        $this->assertStringNotContainsString('EC', $html);
    }

    /** Las dos pantallas usan la misma cabecera y ninguna recorta bytes. */
    public function test_las_dos_pantallas_la_usan(): void
    {
        foreach (['operativo/dashboard', 'admin/zonas/index'] as $vista) {
            $fuente = file_get_contents(resource_path("views/{$vista}.blade.php"));

            $this->assertSame(1, substr_count($fuente, '<x-cabecera-zona'), $vista);
            $this->assertStringNotContainsString('substr($zona->nombre', $fuente, $vista);
        }
    }
}
