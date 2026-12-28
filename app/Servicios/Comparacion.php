<?php

namespace App\Servicios;

use App\Matrices\Producto\Catalogo;
use App\Matrices\Registro;
use App\Models\Licencia;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Collection;

/** Los resultados validados de varias zonas, una al lado de otra. No calcula ninguno. */
final class Comparacion
{
    public const MAXIMO = 6;

    /** Las que se dibujan: tienen una escala fija. Título, máximo y nota de cada una. */
    private const GRAFICOS = [
        'vtt'        => ['Vocación turística', 3, 'De 0 a 3'],
        'paisaje'    => ['Paisaje', 5, 'De 0 a 5'],
        'percepcion' => ['Percepción de la localidad', 100, 'De 0 a 100 %'],
        'irritacion' => ['Irritación turística', 10, 'De 0 a 10, la mayor de visitantes y residentes. Menos es mejor'],
    ];

    /**
     * @param  Collection<int, Zona>  $zonas de un mismo cliente
     * @return array{grupos: array<string, array{filas: list<array{nombre: string, veredictos: array<int, ?Veredicto>}>, sin: list<string>}>, graficos: list<array>}
     */
    public static function de(Collection $zonas, User $usuario): array
    {
        $clavesDiagnostico = array_values(array_filter(
            array_diff(array_keys(Registro::ENTRADAS), ['inventario']), $zonas->first()->incluye(...)
        ));

        $diagnostico = Veredictos::deZonas($zonas, $clavesDiagnostico);
        $producto    = $zonas->mapWithKeys(fn (Zona $z) => [$z->id => self::producto(new EstadoProducto($z, $usuario))])->all();

        return [
            'grupos' => array_filter([
                'Diagnóstico' => self::grupo(array_intersect_key(Registro::ENTRADAS, array_flip($clavesDiagnostico)), $diagnostico),
                'Producto'    => $zonas->first()->incluye(Licencia::PRODUCTO) ? self::grupo(Catalogo::ENTRADAS, $producto) : null,
            ]),
            'graficos' => self::graficos($zonas, $diagnostico),
        ];
    }

    /** Donde se evalúan varios no hay una nota de la zona: solo cuántos hay. */
    private static function producto(EstadoProducto $estado): array
    {
        $veredictos = $estado->veredictos();

        foreach (Catalogo::ENTRADAS as $clave => $entrada) {
            if ($entrada['varias'] !== null && ($n = $estado->validadas($clave)->count()) > 0) {
                $veredictos[$clave] = new Veredicto("{$n} " . $entrada['varias'][$n === 1 ? 'uno' : 'muchos'], null, 'neutro');
            }
        }

        return $veredictos;
    }

    private static function grupo(array $entradas, array $porZona): array
    {
        $filas = [];
        $sin   = [];

        foreach ($entradas as $clave => $entrada) {
            $veredictos = array_map(fn (array $v) => $v[$clave] ?? null, $porZona);

            if (array_filter($veredictos) === []) {
                $sin[] = $entrada['nombre'];
            } else {
                $filas[] = ['nombre' => $entrada['nombre'], 'veredictos' => $veredictos];
            }
        }

        return compact('filas', 'sin');
    }

    /** Las barras salen de la cifra que enseña la tabla: no pueden decir otra cosa. */
    private static function graficos(Collection $zonas, array $veredictos): array
    {
        $graficos = [];

        foreach (self::GRAFICOS as $clave => [$titulo, $maximo, $nota]) {
            $barras = [];
            foreach ($zonas as $zona) {
                if ($v = $veredictos[$zona->id][$clave] ?? null) {
                    $valor    = max(array_map('floatval', explode(' · ', $v->cifra)));
                    $barras[] = ['nombre' => $zona->nombre, 'proporcion' => $valor / $maximo, 'texto' => $v->cifra];
                }
            }

            // Con una sola barra no hay nada que comparar.
            if (count($barras) > 1) {
                $graficos[] = compact('titulo', 'nota', 'barras');
            }
        }

        return $graficos;
    }
}
