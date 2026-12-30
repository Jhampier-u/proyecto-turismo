<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Models\Zona;
use App\Models\Lugar;
use App\Models\User;
use App\Models\InventarioImagen;
use App\Servicios\Avisos;
use App\Servicios\EstadoProducto;
use App\Servicios\EstadoZona;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ZonaController extends Controller
{
    private const MENSAJES = [
        'imagen.max' => 'La imagen pesa más de 10 MB.',
        'imagen.*'   => 'Esa imagen no se puede usar: tiene que ser JPG, PNG o WebP.',
    ];

    /**
     * Reglas comunes de creación y edición.
     *
     * El jefe se restringe por rol: antes bastaba con que el id
     * existiera, así que se podía asignar como jefe a un estudiante y la zona
     * quedaba bloqueada en borrador sin explicación (solo el rol jefe_zona
     * puede confirmar evaluaciones).
     *
     * Rule::exists consulta la tabla, no el modelo: sin filtrar aquí la
     * organización se podría asignar el lugar o el jefe de otro cliente.
     *
     * El equipo no está: lo elige el jefe en «Mi equipo».
     */
    private function reglas(): array
    {
        $propio = fn(string $tabla) => Rule::exists($tabla, 'id')->where('organizacion_id', Auth::user()->organizacion_id);

        return [
            'nombre'       => 'required|string|max:150',
            'descripcion'  => 'nullable|string',
            'lugar_id'     => ['required', $propio('lugares')],
            // Sin jefe se puede crear: a quien la dirija se le invita después.
            'jefe_user_id' => ['nullable', $propio('users')->where('role_id', User::ROL_JEFE)],
            'imagen'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
        ];
    }

    /** Cómo va una zona contando los dos módulos. */
    private const AVANCES = ['sin_empezar' => 'Sin empezar', 'en_curso' => 'En curso', 'terminada' => 'Terminadas'];

    private static function avanceDe(array ...$modulos): string
    {
        return match (0) {
            array_sum(array_column($modulos, 'hechas')) + array_sum(array_column($modulos, 'borradores'))      => 'sin_empezar',
            array_sum(array_column($modulos, 'sin_empezar')) + array_sum(array_column($modulos, 'borradores')) => 'terminada',
            default => 'en_curso',
        };
    }

    public function index(Request $request) {
        $buscar = $this->filtro($request, 'buscar');
        $lugar  = $this->filtroId($request, 'lugar');
        $jefe   = $this->filtroId($request, 'jefe', 'sin');
        $avance = $this->filtro($request, 'avance');
        $avance = isset(self::AVANCES[$avance]) ? $avance : '';

        // El avance no está en ninguna columna: se calcula para todas las zonas,
        // con un número fijo de consultas, y luego se filtra y se pagina.
        $todas    = Zona::orderBy('nombre')->orderBy('id')->get();
        $progreso = EstadoZona::progresoDe($todas);
        $producto = EstadoProducto::progresoDe($todas);
        $avances  = $todas->mapWithKeys(fn(Zona $z) => [$z->id => self::avanceDe($progreso[$z->id], $producto[$z->id])]);

        $zonas = Zona::with(['lugar', 'jefe'])->withCount(['equipo', 'inventarios'])
            ->when($buscar !== '', fn($q) => $q->whereLike('nombre', "%{$buscar}%"))
            ->when($lugar !== '', fn($q) => $q->where('lugar_id', $lugar))
            ->when($jefe === 'sin', fn($q) => $q->whereNull('jefe_user_id'))
            ->when($jefe !== '' && $jefe !== 'sin', fn($q) => $q->where('jefe_user_id', $jefe))
            ->when($avance !== '', fn($q) => $q->whereKey($avances->filter(fn(string $a) => $a === $avance)->keys()))
            ->orderBy('nombre')->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.zonas.index', compact('zonas', 'progreso', 'producto', 'buscar', 'lugar', 'jefe', 'avance') + [
            'avances' => self::AVANCES,
            'lugares' => Lugar::whereIn('id', $todas->pluck('lugar_id'))->orderBy('nombre')->pluck('nombre', 'id'),
            'jefes'   => User::whereIn('id', $todas->pluck('jefe_user_id')->filter())->orderBy('name')->pluck('name', 'id'),
            'cifras'  => ['total' => $todas->count(), 'sin_jefe' => $todas->whereNull('jefe_user_id')->count()]
                + array_replace(array_fill_keys(array_keys(self::AVANCES), 0), $avances->countBy()->all()),
            'hayLugares' => $todas->isNotEmpty() || Lugar::exists(),
        ]);
    }

    /** @return ?string por qué no se puede crear otra */
    private function sinSitio(): ?string
    {
        $organizacion = Auth::user()->organizacion;

        if ($organizacion === null || $organizacion->cabeOtraZona()) {
            return null;
        }
        $max = $organizacion->licencia->max_zonas;

        return 'La licencia es para ' . ($max === 1 ? '1 zona' : "{$max} zonas") . ' y ya no queda sitio. Habla con nosotros para ampliarla.';
    }

    public function create() {
        if ($error = $this->sinSitio()) {
            return redirect()->route('admin.zonas.index')->with('error', $error);
        }

        // Sin lugares, el formulario no se puede terminar.
        if (Lugar::doesntExist()) {
            return redirect()->route('admin.lugares.create')->with('success', 'Antes de la zona hace falta el lugar donde está: el cantón, la parroquia o el sector.');
        }

        $zona = new Zona();
        $lugares = Lugar::orderBy('nombre')->get();
        $jefes = User::where('role_id', User::ROL_JEFE)->orderBy('name')->get();
        return view('admin.zonas.form', compact('zona', 'lugares', 'jefes'));
    }

    public function store(Request $request) {
        if ($error = $this->sinSitio()) {
            return redirect()->route('admin.zonas.index')->with('error', $error);
        }

        $validated = $request->validate($this->reglas(), self::MENSAJES);

        $data = [
            'nombre'       => $validated['nombre'],
            // 'descripcion' es nullable: si no viene en el request, validate()
            // no la incluye en el array devuelto.
            'descripcion'  => $validated['descripcion'] ?? null,
            'lugar_id'     => $validated['lugar_id'],
            'jefe_user_id' => $validated['jefe_user_id'] ?? null,
        ];

        if ($request->hasFile('imagen')) {
            $data['imagen_path'] = $request->file('imagen')->store('zonas');
        }

        $zona = Zona::create($data);
        if ($zona->jefe !== null) {
            Avisos::zona($zona->jefe, $zona, true);
        }

        return redirect()->route('admin.zonas.index')->with('success', 'Zona creada correctamente.');
    }

    public function edit($id) {
        $zona = Zona::findOrFail($id);
        $lugares = Lugar::orderBy('nombre')->get();
        $jefes = User::where('role_id', User::ROL_JEFE)->orderBy('name')->get();
        return view('admin.zonas.form', compact('zona', 'lugares', 'jefes'));
    }

    public function update(Request $request, $id) {
        $zona = Zona::findOrFail($id);

        $validated = $request->validate($this->reglas(), self::MENSAJES);

        $data = [
            'nombre'       => $validated['nombre'],
            'descripcion'  => $validated['descripcion'] ?? null,
            'lugar_id'     => $validated['lugar_id'],
            'jefe_user_id' => $validated['jefe_user_id'] ?? null,
        ];

        // Subir una imagen nueva y marcar "quitar imagen" a la vez son órdenes
        // contradictorias: antes se guardaba el archivo y luego se anulaba la
        // referencia, dejándolo huérfano en disco. Gana la imagen nueva.
        if ($request->hasFile('imagen')) {
            if ($zona->imagen_path) {
                Storage::delete($zona->imagen_path);
            }
            $data['imagen_path'] = $request->file('imagen')->store('zonas');
        } elseif ($request->input('quitar_imagen') == '1' && $zona->imagen_path) {
            Storage::delete($zona->imagen_path);
            $data['imagen_path'] = null;
        }

        $anterior = $zona->jefe;
        $zona->update($data);

        if ($zona->wasChanged('jefe_user_id')) {
            $anterior && Avisos::zona($anterior, $zona, false);
            $zona->unsetRelation('jefe')->jefe && Avisos::zona($zona->jefe, $zona, true);
            Bitacora::anotar($zona->organizacion_id, Auth::user(), "Cambió el jefe de la zona {$zona->nombre} a " . ($zona->jefe?->name ?? 'nadie'));
        }

        return redirect()->route('admin.zonas.index')->with('success', 'Zona actualizada correctamente.');
    }

    public function destroy($id) {
        $zona = Zona::findOrFail($id);

        // La cascada de la base de datos borra inventarios e inventario_imagenes,
        // pero no los archivos: hay que recogerlos antes de perder las filas.
        $archivos = InventarioImagen::whereIn(
            'inventario_id',
            $zona->inventarios()->select('id')
        )->pluck('ruta_archivo');

        if ($zona->imagen_path) {
            $archivos->push($zona->imagen_path);
        }

        $zona->delete();

        Storage::delete($archivos->all());

        return redirect()->route('admin.zonas.index')->with('success', 'Zona eliminada correctamente.');
    }
}
