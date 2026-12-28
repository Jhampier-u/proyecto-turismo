<?php

namespace App\Servicios;

use App\Matrices\Producto\Catalogo;
use App\Models\EvaluacionProducto;
use App\Models\Licencia;
use App\Models\SolicitudValidacion;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * El módulo Producto de una zona, para un usuario. Es a Producto lo que
 * EstadoZona a Diagnóstico, con las mismas filas y los mismos recuentos.
 *
 * Una matriz con varias evaluaciones cuenta como una sola: está validada cuando
 * lo están todas las suyas.
 */
final class EstadoProducto
{
    /** @var array<string, Collection<int, EvaluacionProducto>> */
    private readonly array $evaluaciones;

    /** @var Collection<int, SolicitudValidacion> las abiertas, por evaluación */
    private readonly Collection $pedidas;

    public function __construct(private readonly Zona $zona, private readonly User $usuario)
    {
        $porMatriz = $zona->incluye(Licencia::PRODUCTO) ? EvaluacionProducto::with('user')
            ->where('zona_id', $zona->id)->orderBy('nombre')->orderBy('id')->get()->groupBy('matriz') : collect();

        $this->evaluaciones = array_map(
            fn(string $clave) => $porMatriz->get($clave, collect()),
            array_combine(array_keys(Catalogo::ENTRADAS), array_keys(Catalogo::ENTRADAS))
        );

        $this->pedidas = SolicitudValidacion::abiertas()->with('user')
            ->where('zona_id', $zona->id)->whereNotNull('evaluacion_producto_id')->get()->keyBy('evaluacion_producto_id');
    }

    /** @param iterable<string> $estados los de todas las evaluaciones de una matriz */
    private static function estadoDe(iterable $estados): string
    {
        $estados = collect($estados);

        return match (true) {
            $estados->isEmpty()                             => 'sin_empezar',
            $estados->every(fn($e) => $e === 'confirmado') => 'validada',
            default                                         => 'borrador',
        };
    }

    /** @return array{hechas: int, borradores: int, sin_empezar: int, total: int} */
    private static function recuento(Zona $zona, array $estados): array
    {
        // Sin el módulo en la licencia no hay nada que contar.
        if (! $zona->incluye(Licencia::PRODUCTO)) {
            return ['hechas' => 0, 'borradores' => 0, 'sin_empezar' => 0, 'total' => 0];
        }

        $cuantos = array_count_values($estados);
        $hechas  = $cuantos['validada'] ?? 0;
        $medias  = $cuantos['borrador'] ?? 0;
        $total   = count(Catalogo::ENTRADAS);

        return ['hechas' => $hechas, 'borradores' => $medias, 'sin_empezar' => $total - $hechas - $medias, 'total' => $total];
    }

    public function desglose(): array
    {
        return self::recuento($this->zona, array_map(fn(Collection $e) => self::estadoDe($e->pluck('estado')), $this->evaluaciones));
    }

    /** El recuento de muchas zonas con una sola consulta. */
    public static function progresoDe(Collection $zonas): array
    {
        (new EloquentCollection($zonas))->loadMissing('organizacion.licencia');

        $filas = EvaluacionProducto::whereIn('zona_id', $zonas->pluck('id'))
            ->toBase()->get(['zona_id', 'matriz', 'estado'])->groupBy('zona_id');

        return $zonas->mapWithKeys(fn(Zona $zona) => [$zona->id => self::recuento(
            $zona,
            $filas->get($zona->id, collect())->groupBy('matriz')
                ->map(fn(Collection $f) => self::estadoDe($f->pluck('estado')))->values()->all()
        )])->all();
    }

    /** @return array<string, array{titulo: string, filas: list<FilaMatriz>}> */
    public function grupos(): array
    {
        return array_map(fn(string $grupo) => [
            'titulo' => Catalogo::GRUPOS[$grupo]['titulo'],
            'filas'  => array_map(fn(string $clave) => $this->fila($clave), array_keys(Catalogo::deGrupo($grupo))),
        ], array_combine(array_keys(Catalogo::GRUPOS), array_keys(Catalogo::GRUPOS)));
    }

    /** @return array<string, ?Veredicto> el de cada matriz validada de una sola evaluación */
    public function veredictos(): array
    {
        $veredictos = [];
        foreach ($this->evaluaciones as $clave => $evaluaciones) {
            $unica = Catalogo::ENTRADAS[$clave]['varias'] === null ? $evaluaciones->first() : null;

            $veredictos[$clave] = $unica?->validada() ? $unica->resultado()?->resumen() : null;
        }

        return $veredictos;
    }

    /** @return Collection<int, EvaluacionProducto> las validadas de una matriz */
    public function validadas(string $clave): Collection
    {
        return $this->evaluaciones[$clave]->filter->validada()->values();
    }

    public function hayValidadas(): bool
    {
        return collect($this->evaluaciones)->flatten()->contains(fn(EvaluacionProducto $e) => $e->validada());
    }

    public function fila(string $clave): FilaMatriz
    {
        return Catalogo::ENTRADAS[$clave]['varias'] === null ? $this->filaUnica($clave) : $this->filaVarias($clave);
    }

    private function filaUnica(string $clave): FilaMatriz
    {
        $entrada    = Catalogo::ENTRADAS[$clave];
        $evaluacion = $this->evaluaciones[$clave]->first();

        if ($evaluacion === null) {
            return new FilaMatriz(
                clave:   $clave,
                nombre:  $entrada['nombre'],
                icono:   $entrada['icono'],
                estado:  'sin_empezar',
                detalle: Catalogo::instrumento($clave)->tamano() . ' · sin empezar',
                url:     route('operativo.producto.matriz.edit', [$this->zona->id, $clave]),
                accion:  'Empezar',
            );
        }

        $firma = EstadoZona::firma($evaluacion);

        if ($evaluacion->validada()) {
            return new FilaMatriz(
                clave:   $clave,
                nombre:  $entrada['nombre'],
                icono:   $entrada['icono'],
                estado:  'validada',
                detalle: 'Validada' . $firma,
                url:     $evaluacion->ruta('resultados'),
                accion:  'Ver',
            );
        }

        $avance   = $evaluacion->instrumento()->avance($evaluacion->respuestas);
        $completa = $avance['respondidos'] >= $avance['total'];

        return new FilaMatriz(
            clave:   $clave,
            nombre:  $entrada['nombre'],
            icono:   $entrada['icono'],
            estado:  'borrador',
            detalle: "Borrador · {$avance['respondidos']} de {$avance['total']} respondidos{$firma}",
            url:     $evaluacion->ruta('edit'),
            accion:  'Continuar',
            puedeValidar:    $completa && $this->usuario->esJefe(),
            avisoValidacion: EstadoZona::textoDeSolicitud($this->usuario, $this->pedidas->has($evaluacion->id), $this->pedidas->get($evaluacion->id)?->user?->name)
                ?? ($completa && $this->usuario->esEquipo() ? 'Completa: ya puedes pedir la validación' : null),
        );
    }

    private function filaVarias(string $clave): FilaMatriz
    {
        $entrada      = Catalogo::ENTRADAS[$clave];
        $evaluaciones = $this->evaluaciones[$clave];
        $n            = $evaluaciones->count();
        $validadas    = $evaluaciones->filter->validada()->count();
        $listas       = $evaluaciones->reject->validada()
            ->filter(fn(EvaluacionProducto $e) => $e->instrumento()->completa($e->respuestas))->count();

        $pedidas = $evaluaciones->filter(fn(EvaluacionProducto $e) => $this->pedidas->has($e->id))->count();

        return new FilaMatriz(
            clave:   $clave,
            nombre:  $entrada['nombre'],
            icono:   $entrada['icono'],
            estado:  self::estadoDe($evaluaciones->pluck('estado')),
            detalle: $n === 0
                ? "Uno o varios {$entrada['varias']['muchos']} · sin empezar"
                : "{$n} " . $entrada['varias'][$n === 1 ? 'uno' : 'muchos'] . " · {$validadas} con la evaluación validada",
            url:     route('operativo.producto.matriz.edit', [$this->zona->id, $clave]),
            accion:  $n === 0 ? 'Empezar' : 'Abrir',
            avisoValidacion: match (true) {
                $pedidas > 0 && $this->usuario->esJefe() => $pedidas === 1 ? 'Te piden validar 1' : "Te piden validar {$pedidas}",
                $listas === 0 || $this->usuario->esAdmin() || $this->usuario->esSuperadmin() => null,
                $this->usuario->esJefe() => $listas === 1 ? '1 lista para validar' : "{$listas} listas para validar",
                default                  => ($listas === 1 ? '1 completa' : "{$listas} completas") . ($pedidas > 0 ? ", {$pedidas} con la validación pedida" : ': ya puedes pedir la validación'),
            },
        );
    }

    /** La evaluación que el usuario tocó más recientemente en estas zonas. */
    public static function ultimaTocadaPor(User $usuario, Collection $zonas): ?EvaluacionProducto
    {
        if (! ($usuario->organizacion?->incluye(Licencia::PRODUCTO) ?? true)) {
            return null;
        }

        return EvaluacionProducto::where('user_id', $usuario->id)
            ->whereIn('zona_id', $zonas->pluck('id'))
            ->whereNotNull('updated_at')
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->first();
    }

    /** @return ?array{zona: Zona, fila: FilaMatriz} la primera matriz sin validar */
    public static function siguientePendiente(User $usuario, Collection $zonas, array $progreso): ?array
    {
        $zona = $zonas->first(fn(Zona $z) => $progreso[$z->id]['hechas'] < $progreso[$z->id]['total']);

        if ($zona === null) {
            return null;
        }

        $estado = new self($zona, $usuario);

        foreach (array_keys(Catalogo::ENTRADAS) as $clave) {
            $fila = $estado->fila($clave);

            if ($fila->estado !== 'validada') {
                return ['zona' => $zona, 'fila' => $fila];
            }
        }

        return null;
    }
}
