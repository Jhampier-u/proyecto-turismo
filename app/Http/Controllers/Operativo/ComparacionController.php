<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\Comparacion;
use App\Servicios\EstadoProducto;
use App\Servicios\EstadoZona;
use App\Servicios\Excel;
use App\Servicios\FichaZona;
use App\Servicios\Veredicto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ComparacionController extends Controller
{
    /** Las que salen sin elegir ninguna. */
    private const DE_ENTRADA = 4;

    public function index(Request $request)
    {
        [$todas, $elegidas] = $this->zonas($request);

        return view('operativo.comparar', [
            'todas'    => $todas,
            'elegidas' => $elegidas,
            'progreso' => EstadoZona::progresoDe($elegidas),
            'producto' => EstadoProducto::progresoDe($elegidas),
        ] + ($elegidas->count() > 1 ? Comparacion::de($elegidas, Auth::user()) : ['grupos' => [], 'graficos' => []]));
    }

    public function excel(Request $request)
    {
        [, $zonas] = $this->zonas($request);

        if ($zonas->count() < 2) {
            return redirect()->route('operativo.comparar');
        }

        $filas = [
            [['Comparación de zonas', 'titulo']],
            ['Generado', now()->setTimezone(FichaZona::ZONA_HORARIA)->format('d/m/Y H:i')],
            [],
            array_map(fn (string $c) => [$c, 'cabecera'], ['Módulo', 'Matriz', ...$zonas->pluck('nombre')->all()]),
        ];

        foreach (Comparacion::de($zonas, Auth::user())['grupos'] as $modulo => $grupo) {
            foreach ($grupo['filas'] as $fila) {
                $filas[] = [$modulo, $fila['nombre'], ...$zonas->map(function (Zona $z) use ($fila): array {
                    $v = $fila['veredictos'][$z->id];

                    return $v instanceof Veredicto ? [$v->texto(), $v->tono] : ['Sin validar', 'texto'];
                })->all()];
            }
        }

        $libro = new Excel;
        $libro->hoja('Comparación', $filas);

        return $libro->descargar('comparacion-de-zonas.xlsx');
    }

    /** @return array{0: Collection<int, Zona>, 1: Collection<int, Zona>} las suyas y las que se comparan */
    private function zonas(Request $request): array
    {
        /** @var User $usuario */
        $usuario = Auth::user();

        $consulta = match (true) {
            $usuario->esAdmin()  => Zona::query(),
            $usuario->esJefe()   => $usuario->zonasComoJefe(),
            $usuario->esEquipo() => $usuario->zonasComoEquipo(),
            default              => abort(403),
        };
        $todas = $consulta->with('lugar')->orderBy('nombre')->orderBy('zonas.id')->get();

        $pedidas = $request->query('zonas');

        if ($pedidas !== null) {
            $ids = array_filter((array) $pedidas, 'is_string');

            return [$todas, $todas->filter(fn (Zona $z) => in_array((string) $z->id, $ids, true))->take(Comparacion::MAXIMO)->values()];
        }

        $diagnostico = EstadoZona::progresoDe($todas);
        $producto    = EstadoProducto::progresoDe($todas);
        $conMas      = $todas->sortByDesc(fn (Zona $z) => $diagnostico[$z->id]['hechas'] + $producto[$z->id]['hechas'])
            ->take(self::DE_ENTRADA)->modelKeys();

        return [$todas, $todas->only($conMas)->values()];
    }
}
