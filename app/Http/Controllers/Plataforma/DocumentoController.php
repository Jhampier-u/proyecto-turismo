<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Documento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;

class DocumentoController extends Controller
{
    public function store(Request $request)
    {
        $datos = $request->validateWithBag('documento', [
            'curso_id'   => ['nullable', 'integer', 'exists:cursos,id'],
            'titulo'     => ['required', 'string', 'max:150'],
            'archivo'    => ['required', File::types(Documento::EXTENSIONES)->max(Documento::MAXIMO)],
            'con_manual' => ['nullable', 'boolean'],
        ], ['archivo.*' => 'Elige un PDF, Word, Excel, PowerPoint o imagen de hasta 20 MB.']);

        $archivo = $request->file('archivo');

        Documento::create([
            'curso_id'   => $datos['curso_id'] ?? null,
            'titulo'     => $datos['titulo'],
            // El disco de producción es público por defecto; esto solo se baja pasando por la aplicación.
            'ruta'       => $archivo->store('documentos', ['visibility' => 'private']),
            'extension'  => $archivo->extension(),
            'tamano'     => $archivo->getSize(),
            'con_manual' => $request->boolean('con_manual') && empty($datos['curso_id']),
        ]);

        return back()->with('success', 'Documento subido.');
    }

    public function destroy(Documento $documento)
    {
        $documento->delete();
        Storage::delete($documento->ruta);

        return back()->with('success', 'Documento borrado.');
    }
}
