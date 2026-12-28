<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\SolicitudValidacion;
use App\Models\Tarea;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\Actividades;
use App\Servicios\EstadoProducto;
use App\Servicios\EstadoZona;
use App\Servicios\Tareas;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Los órdenes que la tabla ofrece. Es la lista blanca: lo que no esté
     * aquí cae al de por defecto.
     */
    private const ORDENES = ['nombre', 'lugar', 'progreso'];

    /** Con cuántos días de margen un plazo sale en el inicio del jefe. */
    private const DIAS_PROXIMOS = 7;

    private const DIRECCIONES = ['asc', 'desc'];

    private const ORDEN_POR_DEFECTO = 'nombre';

    private const DIRECCION_POR_DEFECTO = 'asc';

    public function index(Request $request)
    {
        $user = Auth::user();

        // El admin no usa este dashboard — tiene el suyo propio
        if ($user->esAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->esSuperadmin()) {
            return redirect()->route('plataforma.inicio');
        }

        $zonas = match (true) {
            $user->esJefe()   => $user->zonasComoJefe()->with('lugar')->get(),
            $user->esEquipo() => $user->zonasComoEquipo()->with('lugar')->get(),
            default           => collect(),
        };

        // Antes esto eran cuatro consultas manuales que había que ampliar con
        // cada matriz nueva; una de ellas se olvidó y Paisaje quedó fuera.
        //
        // progresoDe() resuelve todas las zonas con un número fijo de
        // consultas (una por matriz). Instanciar un EstadoZona por zona aquí
        // costaba una consulta por matriz Y por zona — correcto pero no
        // escalaba con la lista de zonas del jefe.
        $progreso = EstadoZona::progresoDe($zonas);
        $producto = EstadoProducto::progresoDe($zonas);

        // Las cifras de conjunto, calculadas aquí y no en un @php de la vista:
        // el panel de admin ya recibe su $resumen así, y las dos portadas del
        // sistema se parecen también por dentro.
        $deModulo = fn(array $progreso) => [
            'validadas'  => array_sum(array_column($progreso, 'hechas')),
            'matrices'   => array_sum(array_column($progreso, 'total')),
            'terminadas' => count(array_filter(
                $progreso,
                fn(array $p) => $p['total'] > 0 && $p['hechas'] === $p['total']
            )),
        ];
        $resumen = ['zonas' => $zonas->count(), 'producto' => $deModulo($producto)] + $deModulo($progreso);

        // proximoPaso() recibe $progreso ya calculado -pedirlo dos veces
        // duplicaría las consultas de progresoDe() sin ganar nada- y la
        // colección en el orden POR DEFECTO, no en el que pida la URL:
        // recorre las zonas en el orden que recibe y se detiene en la primera
        // con algo pendiente, así que con el orden de la tabla la
        // recomendación de arriba saltaría de zona cada vez que alguien pulsa
        // una cabecera. El panel es un consejo, no una fila de la lista.
        $proximoPaso = EstadoZona::proximoPaso(
            $user,
            $this->ordenar($zonas, $progreso, self::ORDEN_POR_DEFECTO, self::DIRECCION_POR_DEFECTO),
            $progreso,
            $producto
        );

        [$orden, $dir] = $this->ordenPedido($request);

        $zonas = $this->ordenar($zonas, $progreso, $orden, $dir);

        $inicio = $user->esJefe() ? $this->paraJefe($user, $zonas) : $this->paraEquipo($user, $zonas);

        // Con tareas propias ya sabe por dónde empezar: el consejo sobra.
        if (($inicio['tareas'] ?? collect())->isNotEmpty()) {
            $proximoPaso['siguiente'] = null;

            // Y la que dejó a medias, si es una tarea, ya está en esa lista.
            $ultima = $proximoPaso['ultima'];
            if ($ultima && $inicio['tareas']->contains(fn (array $t) => $t['tarea']->zona_id === $ultima['zona']->id && $t['tarea']->matriz === $ultima['fila']->clave)) {
                $proximoPaso['ultima'] = null;
            }
        }

        return view('operativo.dashboard', compact('zonas', 'progreso', 'producto', 'proximoPaso', 'resumen', 'orden', 'dir') + $inicio);
    }

    /** Lo que espera su respuesta, los plazos que se acercan y qué ha hecho su equipo. */
    private function paraJefe(User $jefe, Collection $zonas): array
    {
        $tareas = Tarea::whereIn('zona_id', $zonas->modelKeys())->whereNotNull('vence_el')->with(['zona', 'user'])->get()
            ->filter(fn (Tarea $t) => $t->diasQueQuedan() <= self::DIAS_PROXIMOS);

        return [
            'solicitudes' => SolicitudValidacion::porResolver($jefe)->with(['zona', 'evaluacionProducto', 'user'])->oldest('id')->get(),
            'plazos'      => Tareas::conEstado($tareas)->where('estado', '!=', 'hecha')->values(),
            'actividad'   => Actividades::recientes($zonas->modelKeys()),
        ];
    }

    /** Sus tareas, lo que le devolvieron y lo que ya le validaron. */
    private function paraEquipo(User $user, Collection $zonas): array
    {
        $tareas = Tareas::conEstado($user->tareas()->whereIn('zona_id', $zonas->modelKeys())->with('zona')->get());

        // La última de cada matriz: si ya la volvió a pedir, no está devuelta.
        $devueltas = SolicitudValidacion::whereIn('zona_id', $zonas->modelKeys())->where('estado', '!=', 'retirada')
            ->with(['zona', 'evaluacionProducto', 'resueltaPor'])->latest('id')->get()
            ->unique(fn (SolicitudValidacion $s) => $s->deLaMatriz()->claveAbierta())
            ->filter(fn (SolicitudValidacion $s) => $s->estado === 'devuelta' && $s->user_id === $user->id && ! $s->deLaMatriz()->validada());

        return [
            'tareas'      => $tareas->where('estado', '!=', 'hecha')->values(),
            'devueltas'   => $devueltas->values(),
            'completadas' => $tareas->where('estado', 'hecha')->values(),
        ];
    }

    /**
     * El orden que pide la URL, o el de por defecto.
     *
     * Lista blanca y caída en silencio, con 200: un `orden` viejo en un
     * enlace compartido, o un `dir=arriba` escrito a mano, no deberían
     * enseñar una pantalla de error en la portada de la aplicación. Y
     * `query()` puede devolver un array -`?orden[]=x`-, que in_array
     * descarta sin reventar.
     *
     * @return array{0: string, 1: string}
     */
    private function ordenPedido(Request $request): array
    {
        $orden = $request->query('orden');
        $dir   = $request->query('dir');

        return [
            in_array($orden, self::ORDENES, true) ? $orden : self::ORDEN_POR_DEFECTO,
            in_array($dir, self::DIRECCIONES, true) ? $dir : self::DIRECCION_POR_DEFECTO,
        ];
    }

    /**
     * Ordena la colección en PHP, no con orderBy en SQL.
     *
     * El progreso no está en ninguna columna: se calcula a partir de las diez
     * matrices. Escribirlo en SQL sería tenerlo en dos idiomas, y son las
     * zonas de un operativo -unas pocas-, así que ordenar en memoria no
     * cuesta nada. Si algún día alguien acumulara cientos, el sitio donde
     * arreglarlo es este mismo método.
     *
     * @param  Collection<int, Zona>  $zonas
     * @param  array<int, array{hechas: int, total: int}>  $progreso
     * @return Collection<int, Zona>
     */
    private function ordenar(Collection $zonas, array $progreso, string $orden, string $dir): Collection
    {
        $clave = match ($orden) {
            'lugar'    => fn(Zona $zona) => $zona->lugar?->nombre ?? '',
            'progreso' => fn(Zona $zona) => $progreso[$zona->id]['total'] > 0
                ? $progreso[$zona->id]['hechas'] / $progreso[$zona->id]['total']
                : 0,
            default    => fn(Zona $zona) => $zona->nombre,
        };

        // Los nombres, en orden natural y sin distinguir mayúsculas: «Zona 10»
        // va después de «Zona 9», y «playa» no se cuela detrás de «Zona» por
        // empezar en minúscula. El progreso es un número y no quiere flags.
        $ordenadas = $orden === 'progreso'
            ? $zonas->sortBy($clave)
            : $zonas->sortBy($clave, SORT_NATURAL | SORT_FLAG_CASE);

        return ($dir === 'desc' ? $ordenadas->reverse() : $ordenadas)->values();
    }
}
