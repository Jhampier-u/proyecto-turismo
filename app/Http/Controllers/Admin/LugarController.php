<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lugar;
use App\Models\Provincia;
use App\Models\Zona;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LugarController extends Controller
{
    private function reglas(Request $request, ?Lugar $lugar = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150', Rule::unique('lugares')
                ->where('organizacion_id', Auth::user()->organizacion_id)
                ->where('provincia_id', $request->input('provincia_id'))
                ->ignore($lugar)],
            'provincia_id' => 'required|exists:provincias,id',
            'descripcion' => 'nullable|string',
        ];
    }

    private const MENSAJES = ['nombre.unique' => 'Ya tienes un lugar con ese nombre en esa provincia.'];

    public function index(Request $request)
    {
        $buscar    = $this->filtro($request, 'buscar');
        $provincia = $this->filtroId($request, 'provincia');
        $sinUso    = $this->filtro($request, 'uso') === 'sin';

        $lugares = Lugar::with('provincia')
            // El contador responde la pregunta útil —¿se puede borrar?— sin una
            // consulta por fila dentro de la vista.
            ->withCount('zonas')
            ->when($buscar !== '', fn($q) => $q->whereLike('nombre', "%{$buscar}%"))
            ->when($provincia !== '', fn($q) => $q->where('provincia_id', $provincia))
            ->when($sinUso, fn($q) => $q->doesntHave('zonas'))
            ->orderBy('nombre')->orderBy('id')
            ->paginate(10)
            // Sin esto, pasar de página pierde el filtro y el usuario cree que
            // la búsqueda no funciona.
            ->withQueryString();

        return view('admin.lugares.index', compact('lugares', 'buscar', 'provincia', 'sinUso') + [
            'provincias' => Provincia::whereIn('id', Lugar::select('provincia_id'))->orderBy('nombre')->pluck('nombre', 'id'),
            'cifras'     => ['total' => Lugar::count(), 'sin_uso' => Lugar::doesntHave('zonas')->count()],
        ]);
    }

    public function create()
    {
        $lugar = new Lugar();
        $provincias = Provincia::orderBy('nombre')->get();
        return view('admin.lugares.form', compact('lugar', 'provincias'));
    }

    public function store(Request $request)
    {
        $validado = $request->validate($this->reglas($request), self::MENSAJES);

        Lugar::create($validado);

        // Quien empieza venía a crear una zona.
        if (Zona::doesntExist()) {
            return redirect()->route('admin.zonas.create')->with('success', 'Lugar creado. Ahora, la zona.');
        }

        return redirect()->route('admin.lugares.index')
            ->with('success', 'Lugar geográfico creado correctamente.');
    }

    public function edit($id)
    {
        $lugar = Lugar::findOrFail($id);
        $provincias = Provincia::orderBy('nombre')->get();
        return view('admin.lugares.form', compact('lugar', 'provincias'));
    }

    public function update(Request $request, $id)
    {
        $lugar = Lugar::findOrFail($id);
        
        $validado = $request->validate($this->reglas($request, $lugar), self::MENSAJES);

        $lugar->update($validado);
        
        return redirect()->route('admin.lugares.index')
            ->with('success', 'Lugar actualizado correctamente');
    }

    public function destroy($id)
    {
        $lugar = Lugar::findOrFail($id);
        
        if ($lugar->zonas()->count() > 0) {
            return back()->with('error', 'No se puede borrar este lugar porque tiene Zonas asociadas.');
        }

        $lugar->delete();
        
        return redirect()->route('admin.lugares.index')
            ->with('success', 'Lugar eliminado correctamente.');
    }
}