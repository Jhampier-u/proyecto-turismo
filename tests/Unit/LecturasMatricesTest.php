<?php

namespace Tests\Unit;

use App\Matrices\Percepcion;
use App\Matrices\Potencialidad;
use PHPUnit\Framework\TestCase;

/**
 * El cuadrante de Potencialidad y la interpretación de Percepción vivían
 * dentro de sus vistas de resultados. Ahora las usan también los
 * veredictos de la página de la zona, así que pasan a sus clases: dos
 * copias de un umbral se separan sin que nada falle.
 */
class LecturasMatricesTest extends TestCase
{
    public function test_cuadrantes_de_potencialidad_en_sus_bordes(): void
    {
        $this->assertSame('Alto Potencial Turístico', Potencialidad::cuadrante(1.0, 1.0));
        $this->assertSame('Potencial Endógeno — Demanda Limitada', Potencialidad::cuadrante(1.0, 0.99));
        $this->assertSame('Potencial Exógeno — Oferta Limitada', Potencialidad::cuadrante(0.99, 1.0));
        $this->assertSame('Bajo Potencial Turístico', Potencialidad::cuadrante(0.99, 0.99));
    }

    public function test_sin_uno_de_los_ejes_no_hay_cuadrante(): void
    {
        $this->assertNull(Potencialidad::cuadrante(null, 1.5));
        $this->assertNull(Potencialidad::cuadrante(1.5, null));
    }

    public function test_interpretacion_de_percepcion_en_sus_bordes(): void
    {
        $this->assertSame('Percepción Favorable', Percepcion::interpretacion(0.70));
        $this->assertSame('Percepción Moderada', Percepcion::interpretacion(0.6999));
        $this->assertSame('Percepción Moderada', Percepcion::interpretacion(0.40));
        $this->assertSame('Percepción Desfavorable', Percepcion::interpretacion(0.3999));
    }
}
