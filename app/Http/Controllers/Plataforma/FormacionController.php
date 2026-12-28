<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Curso;
use App\Models\Documento;
use App\Models\Tutoria;
use App\Servicios\Avisos;
use Illuminate\Http\Request;

class FormacionController extends Controller
{
    public function index()
    {
        return view('plataforma.formacion.index', [
            'cursos'     => Curso::with('organizacion', 'sesiones')->withCount(['inscritos', 'certificados' => fn ($q) => $q->vigentes()])->latest('id')->paginate(15),
            'tutorias'   => Tutoria::with('user', 'organizacion')->whereNull('atendida_at')->oldest('id')->get(),
            'documentos' => Documento::whereNull('curso_id')->orderBy('titulo')->get(),
        ]);
    }

    public function atender(Request $request, Tutoria $tutoria)
    {
        $datos = $request->validateWithBag("tutoria{$tutoria->id}", ['respuesta' => 'required|string|max:2000']);

        // Dos personas de nuestro equipo respondiendo a la vez: vale la primera.
        $respondida = Tutoria::whereKey($tutoria->id)->whereNull('atendida_at')->update($datos + ['atendida_at' => now()]);

        if ($respondida === 0) {
            return back()->with('error', 'Esa petición ya tenía respuesta.');
        }

        Avisos::dar([$tutoria->user], 'tutoria', "Tutoría sobre «{$tutoria->tema}»: ya tienes respuesta.", route('formacion.index', absolute: false), $datos['respuesta']);

        return back()->with('success', 'Respuesta enviada.');
    }
}
