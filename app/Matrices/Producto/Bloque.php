<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

/** Un resultado: el de una hoja del instrumento. Lo pintan igual la pantalla y la ficha. */
final class Bloque
{
    /**
     * @param  ?Veredicto  $veredicto  null en un bloque que solo aporta datos
     * @param  list<string>  $columnas
     * @param  list<list<string>>  $filas
     * @param  list<array{nombre: string, proporcion: float, texto: string}>  $barras  proporcion de 0 a 1
     * @param  ?array{columnas: list<string>, filas: list<list<string>>}  $detalle  solo en pantalla
     */
    public function __construct(
        public readonly string $titulo,
        public readonly ?Veredicto $veredicto,
        public readonly array $columnas = [],
        public readonly array $filas = [],
        public readonly array $barras = [],
        public readonly ?string $explicacion = null,
        public readonly ?array $detalle = null,
    ) {
    }
}
