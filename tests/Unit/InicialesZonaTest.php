<?php

namespace Tests\Unit;

use App\Models\Zona;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InicialesZonaTest extends TestCase
{
    #[DataProvider('nombres')]
    public function test_salen_de_la_parte_distintiva_del_nombre(string $nombre, string $iniciales): void
    {
        $this->assertSame($iniciales, (new Zona(['nombre' => $nombre]))->iniciales());
    }

    public static function nombres(): array
    {
        return [
            'el ejemplo de la spec'          => ['Zona El Cajas - Sector Test', 'EC'],
            'artículo y preposición fuera'   => ['Parque de las Flores', 'PF'],
            'contracción'                    => ['Ruta del Sol', 'RS'],
            'todo en mayúsculas'             => ['ZONA EL CAJAS', 'EC'],
            'una sola palabra'               => ['Girón', 'GI'],
            'una palabra tras «Sector»'      => ['Sector Norte', 'NO'],
            // substr() cortaba la letra por la mitad y daba UTF-8 inválido.
            'primera letra con tilde'        => ['Área Ñandú', 'ÁÑ'],
            'la letra es el nombre'          => ['Zona A', 'A'],
            'el número es el nombre'         => ['Zona 3', '3'],
            'nada distintivo'                => ['Zona', 'ZO'],
            'solo signos'                    => ['---', ''],
        ];
    }
}
