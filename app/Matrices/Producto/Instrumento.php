<?php

namespace App\Matrices\Producto;

/**
 * Lo que toda matriz de Producto sabe hacer con sus propias respuestas.
 *
 * El controlador, la página de la zona y la ficha solo hablan con esto: ninguno
 * sabe si detrás hay criterios puntuados, una tabla de productos o un texto.
 * Los resultados se calculan siempre de las respuestas y no se guardan, así que
 * no pueden quedarse atrás.
 */
abstract class Instrumento
{
    public function __construct(public readonly string $clave)
    {
    }

    /** Cómo de largo es, para la fila de una matriz sin empezar. */
    abstract public function tamano(): string;

    /** Partial del formulario, dentro de operativo/producto. */
    abstract public function vista(): string;

    /**
     * Deja la entrada en la forma en que se guarda: solo lo que el instrumento
     * conoce, y los huecos a null. Se llama antes de validar, para que los
     * errores y el repintado señalen las mismas filas.
     */
    abstract public function limpiar(array $entrada): array;

    /** Reglas de validación; al validar la matriz ($exigir) no se admiten huecos. */
    abstract public function reglas(bool $exigir): array;

    /** Cómo nombrar cada campo en un mensaje de error. */
    abstract public function etiquetas(): array;

    /** @return list<array{ancla: string, etiqueta: string, respondidos: int, total: int}> */
    abstract public function indice(array $respuestas): array;

    /** @return list<Bloque> Solo se llama con las respuestas completas. */
    abstract protected function calcular(array $respuestas): array;

    /** @return array{respondidos: int, total: int} */
    public function avance(array $respuestas): array
    {
        $indice = $this->indice($respuestas);

        return [
            'respondidos' => array_sum(array_column($indice, 'respondidos')),
            'total'       => array_sum(array_column($indice, 'total')),
        ];
    }

    public function completa(array $respuestas): bool
    {
        $avance = $this->avance($respuestas);

        return $avance['respondidos'] >= $avance['total'];
    }

    public function resultado(array $respuestas): ?Resultado
    {
        return $this->completa($respuestas) ? new Resultado($this->calcular($respuestas)) : null;
    }

    /** «a», «a y b», «a, b y c». */
    protected static function enumerar(array $nombres): string
    {
        $ultimo = array_pop($nombres);

        return $nombres === [] ? $ultimo : implode(', ', $nombres) . ' y ' . $ultimo;
    }
}
