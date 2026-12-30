<?php

namespace App\Servicios;

use App\Matrices\Concentracion;
use App\Matrices\Fet;
use App\Matrices\Fit;
use App\Matrices\Involucrados;
use App\Matrices\Irritacion;
use App\Matrices\Paisaje;
use App\Matrices\Percepcion;
use App\Matrices\Potencialidad;
use App\Matrices\ValoracionTerritorial;
use Illuminate\Support\Str;

/** Lo que el equipo escribió en una matriz, para saber si cambió entre pedirla y validarla. */
final class Contenido
{
    public const CAMBIO = 'La matriz cambió mientras la mirabas. Revísala y vuelve a validar.';

    /** Las filas de una lista llevan su id: así se distingue cambiarle el nombre de quitarla. */
    private const FILA = 'fila:';

    /** @return array<string, mixed> */
    public static function de(Matriz $matriz): array
    {
        if ($matriz->evaluacion !== null) {
            return $matriz->evaluacion->enviable();
        }

        return match ($matriz->clave) {
            'involucrados'  => self::filas($matriz->zona->involucrados()->get(), ['nombre', ...Involucrados::campos(), 'tiene_poder', 'tiene_legitimidad', 'tiene_urgencia']),
            'frecuentacion' => ['st' => $matriz->registro()?->st] + self::filas($matriz->zona->frecuentacionSitios()->get(), ['nombre', 'det']),
            default         => $matriz->registro()?->only(array_keys(self::etiquetas($matriz))) ?? [],
        };
    }

    /** Dos contenidos iguales dan la misma, se hayan leído de donde se hayan leído. */
    public static function huella(array $contenido): string
    {
        $contenido = array_filter(array_map(SinPisar::comparable(...), $contenido), fn ($v) => $v !== null);
        ksort($contenido);

        return hash('sha256', json_encode($contenido));
    }

    /** ¿Cambió desde que se pintó la página que llevaba esta huella? Sin huella no se sabe: no. */
    public static function yaNoEs(mixed $vista, Matriz $matriz): bool
    {
        return is_string($vista) && $vista !== self::huella(self::de($matriz));
    }

    /** @return list<string> una frase por cada cosa que cambió */
    public static function cambios(Matriz $matriz, array $antes, array $ahora): array
    {
        $etiquetas = self::etiquetas($matriz);
        $cambios   = [];

        foreach (array_keys($antes + $ahora) as $clave) {
            [$a, $b] = [$antes[$clave] ?? null, $ahora[$clave] ?? null];

            if (SinPisar::comparable($a) === SinPisar::comparable($b)) {
                continue;
            }

            $nombre    = trim($etiquetas[$clave] ?? ($b ?? $a)['nombre'] ?? $clave, '«»');
            $cambios[] = match (true) {
                str_starts_with($clave, self::FILA) => "«{$nombre}»: " . ($a === null ? 'es nuevo' : ($b === null ? 'ya no está' : 'cambió')),
                is_array($a) || is_array($b)        => "{$nombre}: cambió",
                default                             => "{$nombre}: antes " . self::texto($a) . ', ahora ' . self::texto($b),
            };
        }

        return $cambios;
    }

    private static function texto(mixed $valor): string
    {
        return SinPisar::comparable($valor) === null ? 'en blanco' : '«' . Str::limit((string) $valor, 60) . '»';
    }

    private static function filas(iterable $filas, array $campos): array
    {
        $contenido = [];
        foreach ($filas as $fila) {
            $contenido[self::FILA . $fila->id] = $fila->only($campos);
        }

        return $contenido;
    }

    /** @return array<string, string> */
    private static function etiquetas(Matriz $matriz): array
    {
        if ($matriz->evaluacion !== null) {
            return $matriz->evaluacion->instrumento()->etiquetas()
                + ['nombre' => 'Nombre', 'observaciones' => 'Observaciones', 'acciones_mejora' => 'Acciones de mejora'];
        }

        return array_map(fn (string|array $c) => is_array($c) ? $c['nombre'] : $c, match ($matriz->clave) {
            'fit'                    => Fit::todos(),
            'fet'                    => Fet::todos(),
            'paisaje'                => Paisaje::todos(),
            'irritacion'             => Irritacion::todos(),
            'concentracion'          => Concentracion::etiquetas(),
            'percepcion'             => Percepcion::todos() + ['acciones_mejora' => 'Acciones de mejora'],
            'potencialidad'          => Potencialidad::todos(),
            'valoracion_territorial' => ValoracionTerritorial::todos(),
            'frecuentacion'          => ['st' => 'Superficie Territorial'],
            'involucrados'           => [],
        });
    }
}
