<?php

namespace Tests\Unit;

use App\Servicios\FilaMatriz;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** El estado va en la insignia de la fila: la frase de debajo no lo repite. */
class DetalleFilaMatrizTest extends TestCase
{
    #[DataProvider('detalles')]
    public function test_el_detalle_no_repite_el_estado(string $detalle, string $esperado): void
    {
        $fila = new FilaMatriz(
            clave: 'x', nombre: 'X', icono: 'lista', estado: 'borrador',
            detalle: $detalle, url: null, accion: null,
        );

        $this->assertSame($esperado, $fila->detalleSinEstado());
    }

    public static function detalles(): array
    {
        return [
            ['Borrador · 5 de 18 respondidos — Ana, hace 2 días', '5 de 18 respondidos — Ana, hace 2 días'],
            ['Validada — Ana, hace 2 días', 'Ana, hace 2 días'],
            ['Validada · 3 actores — Ana, hace 2 días', '3 actores — Ana, hace 2 días'],
            ['Validada', ''],
            ['18 criterios · sin empezar', '18 criterios'],
            // Lo que no nombra el estado se queda como está.
            ['Todavía sin actores registrados', 'Todavía sin actores registrados'],
            ['1 establecimiento · 0 con la evaluación validada', '1 establecimiento · 0 con la evaluación validada'],
            ['Se desbloquea al validar: FIT y FET', 'Se desbloquea al validar: FIT y FET'],
        ];
    }
}
