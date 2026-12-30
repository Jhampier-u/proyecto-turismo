<?php

namespace App\Servicios;

use App\Models\Zona;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Dos personas con el mismo formulario abierto: guardar no borra lo de la otra.
 *
 * El formulario envía con lo escrito los valores con los que se abrió
 * (<x-partida>). Lo que esta persona no tocó se queda como esté ahora; lo que
 * tocaron las dos con distinto valor se pregunta.
 */
final class SinPisar
{
    private int $sumadas = 0;

    /** @var array<string, mixed> ruta con puntos => lo que hay guardado */
    private array $choques = [];

    private ?string $quien = null;

    /** De uno en uno: entre leer lo guardado y escribir no se cuela nadie. */
    public static function enTurno($zonaId, Closure $guardar): mixed
    {
        return DB::transaction(function () use ($zonaId, $guardar) {
            Zona::withoutGlobalScopes()->whereKey($zonaId)->lockForUpdate()->first(['id']);

            return $guardar();
        });
    }

    /**
     * Junta en la petición lo escrito con lo guardado. Va antes de validar:
     * si se rechaza, lo que se repinta tiene que llevar ya las dos cosas.
     *
     * @param array<string, mixed> $guardado
     * @param array<string, mixed> $enviado con las mismas claves
     */
    public static function juntar(Request $request, array $guardado, array $enviado, ?string $quien = null): self
    {
        $yo      = new self;
        $partida = json_decode(is_string($request->input('partida')) ? $request->input('partida') : '', true);

        if (is_array($partida)) {
            $yo->quien = $quien;
            $request->merge($yo->fusionar($partida, $guardado, $enviado));
        }

        return $yo;
    }

    /**
     * Vuelta al formulario si hay algo que mirar antes de guardar, o null.
     * Quien valida responde de todo, así que también ve lo que se sumó.
     *
     * @param array<string, string> $etiquetas
     */
    public function pregunta(Request $request, array $etiquetas, bool $validando = false): ?RedirectResponse
    {
        if ($this->choques === [] && ! ($validando && $this->sumadas > 0)) {
            return null;
        }

        $choques = [];
        foreach ($this->choques as $ruta => $valor) {
            $choques[] = trim($etiquetas[$ruta] ?? $ruta, '«»') . match (true) {
                $valor === null || $valor === '' || $valor === []  => ': la dejó en blanco',
                is_bool($valor)                                    => $valor ? ': la marcó' : ': la desmarcó',
                str_ends_with($ruta, '_id') || ! is_scalar($valor) => '',
                default                                            => ': puso «' . Str::limit((string) $valor, 80) . '»',
            };
        }

        return back()->withInput()->with('pisado', [
            'quien' => $this->quien(), 'choques' => $choques, 'sumadas' => $this->sumadas,
        ]);
    }

    /** El aviso de guardado, con lo que se sumó si se sumó algo. */
    public function aviso(string $mensaje): string
    {
        return $this->sumadas === 0 ? $mensaje : rtrim($mensaje, '.') . ". {$this->quien()} también guardó cambios mientras tanto: se conservan.";
    }

    private function quien(): string
    {
        return match ($this->quien) {
            null                => 'Otra persona',
            Auth::user()?->name => 'Tu propia cuenta, desde otra ventana,',
            default             => $this->quien,
        };
    }

    private function fusionar(mixed $partida, mixed $guardado, mixed $enviado, string $ruta = ''): mixed
    {
        if (self::esMapa($guardado) || self::esMapa($enviado)) {
            [$partida, $guardado, $enviado] = array_map(fn ($v) => is_array($v) ? $v : [], [$partida, $guardado, $enviado]);

            $juntos = [];
            foreach (array_keys($guardado + $enviado) as $clave) {
                $juntos[$clave] = $this->fusionar($partida[$clave] ?? null, $guardado[$clave] ?? null, $enviado[$clave] ?? null,
                    $ruta === '' ? (string) $clave : "{$ruta}.{$clave}");
            }

            return $juntos;
        }

        [$antes, $ahora, $mio] = array_map(self::comparable(...), [$partida, $guardado, $enviado]);

        if ($ahora === $antes || $ahora === $mio) {
            return $enviado;
        }
        if ($mio === $antes) {
            $this->sumadas++;

            return $guardado;
        }
        $this->choques[$ruta] = $guardado;

        return $enviado;
    }

    /** Las filas de una tabla no tienen nombre propio: la lista entera es una respuesta. */
    private static function esMapa(mixed $valor): bool
    {
        return is_array($valor) && ! array_is_list($valor);
    }

    /** Por la petición todo llega como texto, con los saltos de línea de Windows. */
    private static function comparable(mixed $valor): ?string
    {
        if (is_array($valor)) {
            return $valor === [] ? null : json_encode(array_map(self::comparable(...), $valor));
        }
        $texto = trim(str_replace("\r\n", "\n", (string) $valor));

        return match (true) {
            $texto === ''                                      => null,
            preg_match('/^[+-]?\d{1,15}(\.\d+)?$/', $texto) === 1 => (string) (float) $texto,
            default                                            => $texto,
        };
    }
}
