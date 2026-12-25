<?php

namespace App\Matrices\Producto;

use Closure;

/**
 * Matrices que no puntúan una escala: textos, listas de filas y rejillas.
 *
 * secciones() las describe y de ahí salen el formulario, la validación y el
 * avance. Cada sección es de un tipo:
 *
 *   'campos'  — un valor por campo.                 respuestas[seccion][campo]
 *   'tabla'   — filas que el usuario añade y quita. respuestas[seccion][n][campo]
 *   'rejilla' — filas y columnas fijas, de números. respuestas[seccion][fila][columna]
 *
 * Un campo: etiqueta, tipo (texto, parrafo, fecha, numero, opcion, casillas),
 * y si hace falta opciones, min, max, entero, ayuda y opcional.
 */
abstract class Formulario extends Instrumento
{
    /** @return array<string, array> */
    abstract public function secciones(): array;

    public function vista(): string
    {
        return 'secciones';
    }

    public function limpiar(array $entrada): array
    {
        $limpias = [];

        foreach ($this->secciones() as $clave => $seccion) {
            $bruto = is_array($entrada[$clave] ?? null) ? $entrada[$clave] : [];

            $limpias[$clave] = match ($seccion['tipo']) {
                'campos'  => $this->limpiarFila($seccion['campos'], $bruto),
                'rejilla' => $this->limpiarRejilla($seccion, $bruto),
                'tabla'   => array_values(array_filter(
                    array_map(
                        fn($fila) => $this->limpiarFila($seccion['campos'], is_array($fila) ? $fila : []),
                        $bruto
                    ),
                    // Una fila entera vacía no es una respuesta: es un hueco que se dejó.
                    fn(array $fila) => array_filter($fila, fn($v) => $v !== null && $v !== []) !== []
                )),
            };
        }

        return $limpias;
    }

    private function limpiarFila(array $campos, array $bruto): array
    {
        $fila = [];
        foreach ($campos as $nombre => $campo) {
            $valor = $bruto[$nombre] ?? null;

            $fila[$nombre] = $campo['tipo'] === 'casillas'
                ? array_values(array_unique(array_filter((array) $valor, 'is_string')))
                : self::valor($valor);
        }

        return $fila;
    }

    private function limpiarRejilla(array $seccion, array $bruto): array
    {
        $rejilla = [];
        foreach (array_keys($seccion['filas']) as $fila) {
            foreach (array_keys($seccion['columnas']) as $columna) {
                $celdas = is_array($bruto[$fila] ?? null) ? $bruto[$fila] : [];
                $rejilla[$fila][$columna] = self::valor($celdas[$columna] ?? null);
            }
        }

        return $rejilla;
    }

    /** Un valor suelto o null. Ni JSON admite UTF-8 roto ni PostgreSQL bytes nulos. */
    public static function valor(mixed $valor): string|int|float|null
    {
        if (is_string($valor)) {
            $valor = mb_check_encoding($valor, 'UTF-8') ? trim(str_replace("\0", '', $valor)) : null;
        }

        return is_scalar($valor) && ! is_bool($valor) && $valor !== '' ? $valor : null;
    }

    public function reglas(bool $exigir): array
    {
        $reglas = [];

        foreach ($this->secciones() as $clave => $seccion) {
            if ($seccion['tipo'] === 'rejilla') {
                $reglas["{$clave}.*.*"] = [$exigir ? 'required' : 'nullable', 'numeric', 'min:0', 'max:999999999'];

                continue;
            }

            $prefijo = $clave;

            if ($seccion['tipo'] === 'tabla') {
                $reglas[$clave] = [$exigir ? 'required' : 'nullable', 'array', 'max:' . $seccion['maximo']];
                $prefijo        = "{$clave}.*";
            }

            foreach ($seccion['campos'] as $nombre => $campo) {
                $reglas["{$prefijo}.{$nombre}"] = $this->reglasDe($campo, $exigir);

                if ($campo['tipo'] === 'casillas') {
                    $reglas["{$prefijo}.{$nombre}.*"] = [self::unaDe($campo['opciones'])];
                }
            }
        }

        return $reglas;
    }

    private function reglasDe(array $campo, bool $exigir): array
    {
        $reglas = [$exigir && ! ($campo['opcional'] ?? false) ? 'required' : 'nullable'];

        return array_merge($reglas, match ($campo['tipo']) {
            'texto'    => ['string', 'max:255'],
            'parrafo'  => ['string', 'max:5000'],
            'fecha'    => ['date_format:Y-m-d'],
            'opcion'   => [self::unaDe($campo['opciones'])],
            'casillas' => ['array'],
            'numero'   => [
                ($campo['entero'] ?? false) ? 'integer' : 'numeric',
                'min:' . ($campo['min'] ?? 0),
                'max:' . ($campo['max'] ?? 999999999999),
            ],
        });
    }

    /** Rule::in compara «03» con «3» como números y daría por buena una clave que no existe. */
    private static function unaDe(array $opciones): Closure
    {
        return function (string $campo, mixed $valor, Closure $falla) use ($opciones) {
            if (! is_scalar($valor) || ! array_key_exists((string) $valor, $opciones)) {
                $falla('validation.in')->translate();
            }
        };
    }

    public function etiquetas(): array
    {
        $etiquetas = [];

        foreach ($this->secciones() as $clave => $seccion) {
            $etiquetas[$clave] = "«{$seccion['titulo']}»";

            if ($seccion['tipo'] === 'rejilla') {
                foreach ($seccion['filas'] as $fila => $nombreFila) {
                    foreach ($seccion['columnas'] as $columna => $nombreColumna) {
                        $etiquetas["{$clave}.{$fila}.{$columna}"] = "«{$nombreFila}, {$nombreColumna}»";
                    }
                }

                continue;
            }

            $prefijo = $seccion['tipo'] === 'tabla' ? "{$clave}.*" : $clave;
            foreach ($seccion['campos'] as $nombre => $campo) {
                $etiquetas["{$prefijo}.{$nombre}"] = "«{$campo['etiqueta']}»";
            }
        }

        return $etiquetas;
    }

    public function indice(array $respuestas): array
    {
        $indice = [];

        foreach ($this->secciones() as $clave => $seccion) {
            $datos = $respuestas[$clave] ?? [];

            [$respondidos, $total] = match ($seccion['tipo']) {
                'campos'  => self::recuento($seccion['campos'], $datos),
                'rejilla' => [
                    count(array_filter(array_merge(...array_map('array_values', array_values($datos))), fn($v) => $v !== null)),
                    count($seccion['filas']) * count($seccion['columnas']),
                ],
                'tabla'   => [
                    count(array_filter($datos, function (array $fila) use ($seccion) {
                        [$hechos, $piden] = self::recuento($seccion['campos'], $fila);

                        return $hechos === $piden;
                    })),
                    max(1, count($datos)),
                ],
            };

            $indice[] = ['ancla' => $clave, 'etiqueta' => $seccion['titulo'], 'respondidos' => $respondidos, 'total' => $total];
        }

        return $indice;
    }

    /** @return array{0: int, 1: int} respondidos y pedidos, sin contar los opcionales */
    private static function recuento(array $campos, array $fila): array
    {
        $pedidos = array_filter($campos, fn(array $campo) => ! ($campo['opcional'] ?? false));

        return [
            count(array_filter(array_keys($pedidos), fn(string $c) => ! in_array($fila[$c] ?? null, [null, []], true))),
            count($pedidos),
        ];
    }

    /** Lo escrito, tal cual, para los instrumentos cuyo resultado es el propio texto. */
    protected function tablaDeTexto(array $campos, array $datos): array
    {
        $filas = [];
        foreach ($campos as $nombre => $campo) {
            $valor = $datos[$nombre] ?? null;

            if ($valor === null || $valor === []) {
                continue;
            }

            $filas[] = [$campo['etiqueta'], match ($campo['tipo']) {
                'casillas' => implode(', ', array_map(fn($v) => $campo['opciones'][$v], $valor)),
                'opcion'   => $campo['opciones'][$valor],
                'fecha'    => \Illuminate\Support\Carbon::parse($valor)->format('d/m/Y'),
                default    => (string) $valor,
            }];
        }

        return $filas;
    }

    protected static function dos(float $valor): string
    {
        return number_format($valor, 2, '.', '');
    }

    /** Miles con espacio duro, como los datos de Frecuentación. */
    protected static function cantidad(float $valor, int $decimales = 0): string
    {
        return number_format($valor, $decimales, '.', "\u{00A0}");
    }

    protected static function pct(float $proporcion): string
    {
        return number_format($proporcion * 100, 1, '.', '') . ' %';
    }
}
