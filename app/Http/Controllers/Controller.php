<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** El texto de un filtro de la dirección, o vacío: `?buscar[]=x` no es un error, es nada. */
    protected function filtro(Request $request, string $clave): string
    {
        $valor = $request->query($clave);

        return is_string($valor) ? mb_substr(trim($valor), 0, 100) : '';
    }

    /**
     * Un filtro que es un id o una de las palabras dadas. PostgreSQL da error, y no
     * cero filas, al comparar una columna de números con letras.
     */
    protected function filtroId(Request $request, string $clave, string ...$palabras): string
    {
        $valor = $this->filtro($request, $clave);

        return in_array($valor, $palabras, true) || preg_match('/^\d{1,18}$/', $valor) ? $valor : '';
    }
}
