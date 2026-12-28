<?php

namespace App\Servicios;

use App\Matrices\Producto\Catalogo;
use App\Models\Inventario;
use App\Models\User;
use App\Models\Zona;

/** Los resultados de una zona en Excel: lo mismo que llevan sus dos fichas PDF, en hojas. */
final class ExcelZona
{
    public static function libro(Zona $zona, User $usuario): Excel
    {
        $diagnostico = FichaZona::datos($zona);
        $producto    = FichaProducto::datos($zona, $usuario);
        $libro       = new Excel;

        $libro->hoja('Resumen', self::resumen($zona, $diagnostico, $producto));

        foreach ($diagnostico['secciones'] as $s) {
            $libro->hoja($s['nombre'], [
                [[$s['nombre'], 'titulo']],
                ['Resultado', Excel::dato($s['veredicto']->cifra)],
                ...($s['veredicto']->lectura === null ? [] : [['Lectura', [$s['veredicto']->lectura, $s['veredicto']->tono]]]),
                [],
                ...self::tabla($s['columnas'], $s['filas']),
            ]);
        }

        foreach (collect($producto['secciones'])->groupBy('clave') as $clave => $evaluaciones) {
            $libro->hoja(Catalogo::ENTRADAS[$clave]['nombre'], $evaluaciones->flatMap(self::evaluacion(...))->all());
        }

        $libro->hoja('Inventario', self::inventario($zona));

        return $libro;
    }

    private static function resumen(Zona $zona, array $diagnostico, array $producto): array
    {
        $fila = fn (string $modulo, string $nombre, ?Veredicto $v) => [$modulo, $nombre, ...($v === null
            ? [['Sin validar', 'neutro']]
            : [Excel::dato($v->cifra), $v->lectura === null ? null : [$v->lectura, $v->tono]])];

        return [
            [[$zona->nombre, 'titulo']],
            ['Lugar', collect([$zona->lugar?->nombre, $zona->lugar?->provincia?->nombre])->filter()->join(', ')],
            ['Jefe de zona', $zona->jefe?->name ?? 'Sin asignar'],
            ['Equipo', $zona->equipo->pluck('name')->join(', ') ?: 'Sin equipo asignado'],
            ['Generado', $diagnostico['generada']->format('d/m/Y H:i')],
            [],
            self::cabecera(['Módulo', 'Matriz', 'Resultado', 'Lectura']),
            ...array_map(fn (array $s) => $fila('Diagnóstico', $s['nombre'], $s['veredicto']), $diagnostico['secciones']),
            ...array_map(fn (string $n) => $fila('Diagnóstico', $n, null), $diagnostico['pendientes']),
            ...array_map(fn (array $s) => $fila('Producto', $s['nombre'], $s['veredicto']), $producto['resumen']),
            ...array_map(fn (string $n) => $fila('Producto', $n, null), $producto['pendientes']),
        ];
    }

    /** Las filas de una evaluación de Producto; las de una misma matriz van seguidas en su hoja. */
    private static function evaluacion(array $s): array
    {
        $filas = [[[$s['nombre'], 'titulo']]];

        foreach ($s['bloques'] as $bloque) {
            $v       = $bloque->veredicto;
            $filas[] = [[$bloque->titulo, 'fuerte'], $v === null ? null : Excel::dato($v->cifra), $v?->lectura === null ? null : [$v->lectura, $v->tono]];

            if ($bloque->filas !== []) {
                array_push($filas, ...self::tabla($bloque->columnas, $bloque->filas));
            }
            $filas[] = [];
        }

        foreach (['Observaciones' => $s['observaciones'], 'Acciones de mejora' => $s['mejoras']] as $titulo => $texto) {
            if (filled($texto)) {
                $filas[] = [[$titulo, 'fuerte'], $texto];
            }
        }
        $filas[] = [];

        return $filas;
    }

    private static function inventario(Zona $zona): array
    {
        $zona->loadMissing('inventarios.categoria.padre', 'inventarios.propietario');

        return [
            self::cabecera(['Recurso', 'Categoría', 'Subcategoría', 'Propietario', 'Ubicación', 'Descripción', 'Accesibilidad', 'Equipamiento y servicios', 'Conservación']),
            ...$zona->inventarios->map(fn (Inventario $r) => [
                $r->nombre_recurso, $r->categoria?->padre?->nombre ?? $r->categoria?->nombre, $r->categoria?->padre ? $r->categoria->nombre : null,
                $r->propietario?->nombre, $r->ubicacion_detallada, $r->descripcion, $r->accesibilidad, $r->equipamiento_servicios, $r->estado_conservacion,
            ])->all(),
        ];
    }

    private static function cabecera(array $columnas): array
    {
        return array_map(fn (string $c) => [$c, 'cabecera'], $columnas);
    }

    /** La primera columna es siempre un nombre, aunque alguien le ponga «2026». */
    private static function tabla(array $columnas, array $filas): array
    {
        return [
            self::cabecera($columnas),
            ...array_map(fn (array $fila) => array_map(
                fn (string $celda, int $i) => $i === 0 ? $celda : Excel::dato($celda), $fila, array_keys($fila)
            ), $filas),
        ];
    }
}
