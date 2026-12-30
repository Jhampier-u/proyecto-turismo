<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\Zona;
use App\Servicios\SinPisar;
use App\Models\Inventario;
use App\Models\InventarioImagen;
use App\Models\CategoriaRecurso;
use App\Models\TipoPropietario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InventarioController extends Controller
{
    private const CAMPOS = [
        'categoria_id' => 'Subtipo', 'propietario_id' => 'Propietario', 'nombre_recurso' => 'Nombre del recurso',
        'ubicacion_detallada' => 'Ubicación detallada', 'descripcion' => 'Descripción general', 'accesibilidad' => 'Accesibilidad',
        'equipamiento_servicios' => 'Equipamiento y servicios', 'estado_conservacion' => 'Estado de conservación',
    ];

    /** El navegador ya las reduce; esto es para cuando no puede. */
    private const FOTO = 'image|mimes:jpeg,png,jpg,webp|max:10240';

    private const MENSAJES = [
        'categoria_id.required' => 'Debe seleccionar un subtipo de categoría.',
        'categoria_id.exists'   => 'Debe seleccionar un subtipo válido (no una categoría principal).',
        'fotos.*.max'           => 'La foto :position pesa más de 10 MB.',
        'fotos.*.*'             => 'La foto :position no se puede usar: tiene que ser JPG, PNG o WebP.',
        'nuevas_fotos.*.max'    => 'La foto :position pesa más de 10 MB.',
        'nuevas_fotos.*.*'      => 'La foto :position no se puede usar: tiene que ser JPG, PNG o WebP.',
    ];

    public function index($zonaId)
    {
        $zona = Zona::findOrFail($zonaId);


        $inventarios = $zona->inventarios()->with(['categoria', 'categoria.padre', 'imagenes'])->paginate(12);
        return view('operativo.inventarios.index', compact('zona', 'inventarios'));
    }

    public function create($zonaId)
    {
        $zona = Zona::findOrFail($zonaId);

        $categoriasPadre = CategoriaRecurso::whereNull('parent_id')->get();
        $propietarios = TipoPropietario::all();

        [$categoria, $tipo, $subcategorias] = $this->clasificacion(old('categoria_id'));

        return view('operativo.inventarios.create', compact('zona', 'categoriasPadre', 'propietarios', 'categoria', 'tipo', 'subcategorias'));
    }

    /**
     * El tipo no viaja en el formulario: se deduce del subtipo elegido.
     *
     * Se busca en PHP y no con where('id', ...) porque el valor puede venir de
     * old(), es decir, de lo que alguien haya mandado: un texto o un array no
     * deben llegar a la base (PostgreSQL rechaza comparar un id con «abc»).
     *
     * @return array{0: ?int, 1: ?int, 2: \Illuminate\Support\Collection} subtipo, tipo y subtipos de ese tipo
     */
    private function clasificacion(mixed $categoriaId): array
    {
        $hijas = CategoriaRecurso::whereNotNull('parent_id')->get();

        $elegida = is_scalar($categoriaId)
            ? $hijas->first(fn ($hija) => (string) $hija->id === (string) $categoriaId)
            : null;

        return [
            $elegida?->id,
            $elegida?->parent_id,
            $elegida ? $hijas->where('parent_id', $elegida->parent_id) : collect(),
        ];
    }


    public function subcategorias($id)
    {
        return CategoriaRecurso::where('parent_id', $id)->get();
    }

    public function store(Request $request, $zonaId)
    {
        $request->validate([
            'nombre_recurso' => 'required|string|max:200',
            // Debe ser una categoría hijo (con parent_id no nulo)
            'categoria_id' => [
                // integer antes de exists: exists acepta un array de ids.
                'bail', 'required', 'integer',
                \Illuminate\Validation\Rule::exists('categorias_recurso', 'id')
                    ->whereNotNull('parent_id'),
            ],
            'propietario_id' => 'bail|required|integer|exists:tipos_propietario,id',
            'descripcion' => 'required|string',
            'ubicacion_detallada' => 'nullable|string|max:255',
            'accesibilidad' => 'nullable|string',
            'equipamiento_servicios' => 'nullable|string',
            'estado_conservacion' => 'required|in:Bueno,Regular,Malo',
            // El límite del array es tan necesario como el de cada archivo:
            // sin él, una sola petición puede subir cientos de imágenes.
            'fotos'   => 'nullable|array|max:15',
            'fotos.*' => self::FOTO,
        ], self::MENSAJES);

        //Si falla la subida de fotos, no se crea el inventario
        DB::transaction(function () use ($request, $zonaId) {

            // Crear la Ficha
            $inventario = Inventario::create([
                'zona_id' => $zonaId,
                'categoria_id' => $request->categoria_id,
                'propietario_id' => $request->propietario_id,
                'creado_por_user_id' => auth()->id(),
                'nombre_recurso' => $request->nombre_recurso,
                'ubicacion_detallada' => $request->ubicacion_detallada,
                'descripcion' => $request->descripcion,
                'accesibilidad' => $request->accesibilidad,
                'equipamiento_servicios' => $request->equipamiento_servicios,
                'estado_conservacion' => $request->estado_conservacion,
            ]);

            // Subir y Guardar Fotos
            if ($request->hasFile('fotos')) {
                foreach ($request->file('fotos') as $foto) {
                    $path = $foto->store('inventarios');

                    // Guardar referencia en BD
                    InventarioImagen::create([
                        'inventario_id' => $inventario->id,
                        'ruta_archivo' => $path,
                        'descripcion' => 'Foto subida por ' . auth()->user()->name
                    ]);
                }
            }
        });

        return redirect()->route('operativo.inventarios.index', $zonaId)
            ->with('success', 'Recurso registrado correctamente.');
    }

    public function destroy($zonaId, $inventarioId)
    {
        $inventario = Inventario::where('zona_id', $zonaId)->findOrFail($inventarioId);

        $rutas = $inventario->imagenes->pluck('ruta_archivo');

        $inventario->delete();

        // Los archivos se borran después de confirmar el borrado en BD: si la
        // transacción fallara, no queremos quedarnos sin las imágenes.
        foreach ($rutas as $ruta) {
            Storage::delete($ruta);
        }

        return back()->with('success', 'Recurso eliminado.');
    }

    public function show($zonaId, $inventarioId)
    {
        $zona = Zona::findOrFail($zonaId);
        // Inventario con sus fotos, categoría y propietario (galeria de fotos)
        $inventario = Inventario::with(['imagenes', 'categoria', 'categoria.padre', 'propietario'])
            ->where('zona_id', $zonaId)
            ->findOrFail($inventarioId);

        return view('operativo.inventarios.show', compact('zona', 'inventario'));
    }

    public function edit($zonaId, $inventarioId)
    {
        $zona = Zona::findOrFail($zonaId);
        $inventario = Inventario::with('categoria')
            ->where('zona_id', $zonaId)
            ->findOrFail($inventarioId);

        $categoriasPadre = CategoriaRecurso::whereNull('parent_id')->get();

        // Tras un error manda exactamente lo enviado -también la ausencia, que
        // es lo que ocurre con el subtipo deshabilitado-; si no, lo guardado.
        [$categoria, $tipo, $subcategorias] = $this->clasificacion(
            session()->hasOldInput() ? old('categoria_id') : $inventario->categoria_id
        );

        $propietarios = TipoPropietario::all();

        return view('operativo.inventarios.edit', compact('zona', 'inventario', 'categoriasPadre', 'propietarios', 'categoria', 'tipo', 'subcategorias'));
    }

    public function update(Request $request, $zonaId, $inventarioId)
    {
        return SinPisar::enTurno($zonaId, fn () => $this->actualizar($request, $zonaId, $inventarioId));
    }

    private function actualizar(Request $request, $zonaId, $inventarioId)
    {
        $inventario = Inventario::where('zona_id', $zonaId)->findOrFail($inventarioId);

        $claves = array_keys(self::CAMPOS);
        $juntas = SinPisar::juntar($request, $inventario->only($claves), $request->only($claves));

        if ($pregunta = $juntas->pregunta($request, self::CAMPOS)) {
            return $pregunta;
        }

        $request->validate([
            'nombre_recurso' => 'required|string|max:200',
            'categoria_id' => [
                // integer antes de exists: exists acepta un array de ids.
                'bail', 'required', 'integer',
                \Illuminate\Validation\Rule::exists('categorias_recurso', 'id')
                    ->whereNotNull('parent_id'),
            ],
            'propietario_id' => 'bail|required|integer|exists:tipos_propietario,id',
            'descripcion' => 'required|string',
            'ubicacion_detallada' => 'nullable|string|max:255',
            'accesibilidad' => 'nullable|string',
            'equipamiento_servicios' => 'nullable|string',
            'estado_conservacion' => 'required|in:Bueno,Regular,Malo',
            'nuevas_fotos'   => 'nullable|array|max:15',
            'nuevas_fotos.*' => 'nullable|' . self::FOTO,
        ], self::MENSAJES);

        DB::transaction(function () use ($request, $inventario) {
            $inventario->update([
                'categoria_id' => $request->categoria_id,
                'propietario_id' => $request->propietario_id,
                'nombre_recurso' => $request->nombre_recurso,
                'ubicacion_detallada' => $request->ubicacion_detallada,
                'descripcion' => $request->descripcion,
                'accesibilidad' => $request->accesibilidad,
                'equipamiento_servicios' => $request->equipamiento_servicios,
                'estado_conservacion' => $request->estado_conservacion,
            ]);

            // Subir nuevas fotos
            if ($request->hasFile('nuevas_fotos')) {
                foreach ($request->file('nuevas_fotos') as $foto) {
                    $path = $foto->store('inventarios');
                    InventarioImagen::create([
                        'inventario_id' => $inventario->id,
                        'ruta_archivo' => $path,
                        'descripcion' => 'Agregada en edición'
                    ]);
                }
            }
        });

        return redirect()->route('operativo.inventarios.show', ['zona' => $zonaId, 'inventario' => $inventarioId])
            ->with('success', $juntas->aviso('Recurso actualizado correctamente.'));
    }
}
