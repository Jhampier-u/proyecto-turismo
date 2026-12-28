<?php

namespace App\Servicios;

use App\Matrices\Producto\Catalogo;
use App\Matrices\Registro;
use App\Models\EvaluacionProducto;
use App\Models\SolicitudValidacion;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

/** Una matriz de una zona, de cualquiera de los dos módulos. */
final class Matriz
{
    private Model|false|null $registro = false;

    public function __construct(
        public readonly Zona $zona,
        public readonly string $clave,
        public readonly ?EvaluacionProducto $evaluacion = null,
    ) {}

    /** La que pide una URL, o 404. */
    public static function buscar(Zona $zona, string $clave, ?string $evaluacion): self
    {
        $deProducto = isset(Catalogo::ENTRADAS[$clave]);
        abort_unless($deProducto === ($evaluacion !== null), 404);

        return new self($zona, $clave, $deProducto
            ? EvaluacionProducto::where('zona_id', $zona->id)->where('matriz', $clave)->findOrFail($evaluacion)
            : null);
    }

    public static function deRegistro(Model $registro): ?self
    {
        $zona = Zona::withoutGlobalScopes()->find($registro->zona_id);

        if ($zona === null) {
            return null;
        }

        return $registro instanceof EvaluacionProducto
            ? new self($zona, $registro->matriz, $registro)
            : new self($zona, collect(Registro::matrices())->search(fn (array $e) => $e['modelo'] === $registro::class));
    }

    /** @return list<class-string<Model>> todo lo que se valida */
    public static function modelos(): array
    {
        return [...array_values(array_column(Registro::matrices(), 'modelo')), EvaluacionProducto::class];
    }

    public function nombre(): string
    {
        if ($this->evaluacion === null) {
            return Registro::ENTRADAS[$this->clave]['nombre'];
        }

        $nombre = Catalogo::ENTRADAS[$this->clave]['nombre'];

        return $this->evaluacion->nombre === '' ? $nombre : "{$nombre}: {$this->evaluacion->nombre}";
    }

    /** Las listas de actores y sitios pueden estar completas sin tener todavía registro propio. */
    public function registro(): ?Model
    {
        if ($this->registro === false) {
            $this->registro = $this->evaluacion
                ?? Registro::ENTRADAS[$this->clave]['modelo']::where('zona_id', $this->zona->id)->first();
        }

        return $this->registro;
    }

    public function validada(): bool
    {
        return $this->registro()?->estado === 'confirmado';
    }

    public function completa(): bool
    {
        if ($this->evaluacion !== null) {
            $instrumento = $this->evaluacion->instrumento();
            $respuestas  = $this->evaluacion->respuestas;

            // Las mismas reglas que el botón «Validar» del formulario.
            return $instrumento->completa($respuestas)
                && Validator::make($respuestas, $instrumento->reglas(true))->passes();
        }

        $registro = $this->registro();

        return match (Registro::ENTRADAS[$this->clave]['tipo']) {
            'actores' => $this->zona->involucrados()->exists() && ! $this->zona->involucrados()->incompletos()->exists(),
            'sitios'  => $registro?->st > 0
                && $this->zona->frecuentacionSitios()->exists() && ! $this->zona->frecuentacionSitios()->incompletos()->exists(),
            default   => $registro !== null && EstadoZona::completa(EstadoZona::avanceDe($this->clave, $registro)),
        };
    }

    /** Donde se ve lo que hay: los resultados si se pueden calcular, y si no el formulario. */
    public function url(bool $absoluta = true): string
    {
        $url = match (true) {
            $this->evaluacion !== null => $this->evaluacion->ruta($this->completa() ? 'resultados' : 'edit'),
            default => route(Registro::ENTRADAS[$this->clave]['rutas'][$this->completa() ? 'ver' : 'editar'], $this->zona->id),
        };

        return $absoluta ? $url : parse_url($url, PHP_URL_PATH);
    }

    public function claveAbierta(): string
    {
        return implode(':', array_filter([$this->zona->id, $this->clave, $this->evaluacion?->id]));
    }

    public function solicitudes(): Builder
    {
        return SolicitudValidacion::where('zona_id', $this->zona->id)->where('matriz', $this->clave)
            ->where('evaluacion_producto_id', $this->evaluacion?->id);
    }

    /** @return list<int|string> */
    public function parametros(): array
    {
        return array_values(array_filter([$this->zona->id, $this->clave, $this->evaluacion?->id]));
    }
}
