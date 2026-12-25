<?php

namespace App\Matrices\Producto;

/**
 * Matrices de criterios puntuados: partes, categorías con peso y una escala fija.
 * Los textos y los pesos están en definiciones/{clave}.php.
 */
abstract class Escala extends Instrumento
{
    public const SATISFACCION = [1 => 'Poco satisfactorio', 2 => 'Neutral', 3 => 'Satisfactorio'];

    /** @var array<string, array{nombre: string, categorias: array}> */
    public readonly array $partes;

    /**
     * @param  array<int, string>  $niveles
     * @param  bool  $neutra  si puntuar alto no es «mejor», las píldoras no van de rojo a verde
     */
    public function __construct(string $clave, public readonly array $niveles, public readonly bool $neutra = false)
    {
        parent::__construct($clave);
        $this->partes = require __DIR__ . "/definiciones/{$clave}.php";
    }

    public function vista(): string
    {
        return 'escala';
    }

    public function tamano(): string
    {
        return count($this->items()) . ' criterios';
    }

    public function maximo(): int
    {
        return max(array_keys($this->niveles));
    }

    /** @return array<string, array{codigo: string, texto: string, titulo?: string}> */
    public function items(): array
    {
        $items = [];
        foreach ($this->categorias() as $categoria) {
            $items += $categoria['items'];
        }

        return $items;
    }

    /** Las categorías de todas las partes, en orden. */
    public function categorias(): array
    {
        return array_merge(...array_values(array_column($this->partes, 'categorias')));
    }

    public function limpiar(array $entrada): array
    {
        $limpias = [];
        foreach (array_keys($this->items()) as $campo) {
            $valor = $entrada[$campo] ?? null;
            // El mismo filtro que la regla «integer»: lo que ella acepta («+2») se
            // guarda como entero, y el resto se deja tal cual para que lo rechace.
            $entero          = is_string($valor) ? filter_var($valor, FILTER_VALIDATE_INT) : false;
            $limpias[$campo] = $entero === false ? $valor : $entero;
        }

        return $limpias;
    }

    public function reglas(bool $exigir): array
    {
        $regla = ($exigir ? 'required' : 'nullable')
            . '|integer|min:' . min(array_keys($this->niveles)) . '|max:' . $this->maximo();

        return array_fill_keys(array_keys($this->items()), $regla);
    }

    public function etiquetas(): array
    {
        return array_map(fn(array $item) => '«' . ($item['titulo'] ?? $item['codigo']) . '»', $this->items());
    }

    public function indice(array $respuestas): array
    {
        $indice = [];
        foreach ($this->categorias() as $clave => $categoria) {
            $indice[] = [
                'ancla'       => $clave,
                'etiqueta'    => $categoria['nombre'],
                'respondidos' => count(array_filter(
                    array_keys($categoria['items']),
                    fn(string $campo) => ($respuestas[$campo] ?? null) !== null
                )),
                'total'       => count($categoria['items']),
            ];
        }

        return $indice;
    }

    /** @return array<string, float> media de cada categoría de una parte */
    protected function medias(array $parte, array $respuestas): array
    {
        return array_map(
            fn(array $categoria) => array_sum(array_intersect_key($respuestas, $categoria['items'])) / count($categoria['items']),
            $parte['categorias']
        );
    }

    /** Suma ponderada de las medias. */
    protected function ponderado(array $parte, array $medias): float
    {
        $total = 0.0;
        foreach ($parte['categorias'] as $clave => $categoria) {
            $total += $medias[$clave] * $categoria['peso'];
        }

        return $total;
    }

    /** Categoría, peso, media y aporte: la tabla de ponderación de los Excel. */
    protected function tablaPonderada(array $parte, array $medias): array
    {
        $filas = [];
        foreach ($parte['categorias'] as $clave => $categoria) {
            $filas[] = [
                $categoria['nombre'],
                self::porcentaje($categoria['peso']),
                self::dos($medias[$clave]),
                self::dos($medias[$clave] * $categoria['peso']),
                self::porcentaje($medias[$clave] / $this->maximo()),
            ];
        }

        return $filas;
    }

    protected const COLUMNAS_PONDERADAS = ['Categoría', 'Peso', 'Media', 'Aporte', 'Cumplimiento'];

    /** @return list<array{nombre: string, proporcion: float, texto: string}> */
    protected function barras(array $parte, array $medias, bool $enPorcentaje = false): array
    {
        $barras = [];
        foreach ($parte['categorias'] as $clave => $categoria) {
            $proporcion = $medias[$clave] / $this->maximo();
            $barras[]   = [
                'nombre'     => $categoria['nombre'],
                'proporcion' => $proporcion,
                'texto'      => $enPorcentaje ? self::porcentaje($proporcion) : self::dos($medias[$clave]),
            ];
        }

        return $barras;
    }

    /** Cada criterio con lo que se respondió. */
    protected function detalle(array $parte, array $respuestas): array
    {
        $filas = [];
        foreach ($parte['categorias'] as $categoria) {
            foreach ($categoria['items'] as $campo => $item) {
                $filas[] = [
                    $item['codigo'],
                    $item['titulo'] ?? $item['texto'],
                    $respuestas[$campo] . ' · ' . $this->niveles[$respuestas[$campo]],
                ];
            }
        }

        return ['columnas' => ['Código', 'Criterio', 'Respuesta'], 'filas' => $filas];
    }

    protected static function dos(float $valor): string
    {
        return number_format($valor, 2, '.', '');
    }

    protected static function porcentaje(float $proporcion): string
    {
        // Sin decimal cuando no hace falta: los pesos son casi todos enteros.
        $texto = number_format(round($proporcion * 100, 1), 1, '.', '');

        return (str_ends_with($texto, '.0') ? substr($texto, 0, -2) : $texto) . ' %';
    }
}
