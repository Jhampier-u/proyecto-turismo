<?php

namespace App\Http\Controllers\Formacion;

use App\Http\Controllers\Controller;
use App\Models\Certificado;
use App\Models\Curso;
use App\Models\Documento;
use App\Models\Licencia;
use App\Models\Tutoria;
use App\Models\User;
use App\Servicios\Avisos;
use App\Servicios\GuiaRapida;
use App\Servicios\Manual;
use App\Servicios\Pdfs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Lo que cada cliente tiene para aprender a usar la aplicación y la metodología. */
class FormacionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->esSuperadmin()) {
            return redirect()->route('plataforma.formacion');
        }

        $cursos = Curso::with('sesiones')->withCount('inscritos')
            ->when(! $user->esAdmin(), fn ($q) => $q->whereHas('inscritos', fn ($q) => $q->whereKey($user->id)))
            ->latest('id')->get();

        return view('formacion.index', [
            'rol'          => match (true) { $user->esAdmin() => 'admin', $user->esJefe() => 'jefe', default => 'equipo' },
            'conManual'    => $user->organizacion?->incluye(Licencia::DOCUMENTACION) === true,
            'matrices'     => $this->matrices($user),
            'documentos'   => Documento::whereNull('curso_id')->orderBy('titulo')->get()->filter->loVe($user),
            'cursos'       => $cursos,
            'certificados' => Certificado::vigentes()->where('user_id', $user->id)->latest('id')->get(),
            'tutorias'     => Tutoria::where('user_id', $user->id)->latest('id')->take(5)->get(),
        ]);
    }

    public function guia(string $rol)
    {
        abort_unless(isset(GuiaRapida::ROLES[$rol]), 404);

        return view('formacion.guia', ['rol' => $rol, 'guia' => GuiaRapida::ROLES[$rol]]);
    }

    public function manual(Request $request, string $matriz)
    {
        return $this->pdf($request, $matriz, 'manual');
    }

    public function ficha(Request $request, string $matriz)
    {
        return $this->pdf($request, $matriz, 'ficha');
    }

    private function pdf(Request $request, string $matriz, string $cual)
    {
        abort_unless(isset(Manual::matrices()[$matriz]), 404);

        if (! isset($this->matrices($request->user())[$matriz])) {
            return redirect()->route('formacion.index')->with('error', 'Ese manual no está incluido en la licencia.');
        }

        return Pdfs::descargar("formacion.pdf.{$cual}", ['m' => Manual::de($matriz)], "{$cual}-" . Str::slug($matriz) . '.pdf');
    }

    /** Las que esta persona puede descargar. */
    private function matrices(User $user): array
    {
        if ($user->esSuperadmin()) {
            return Manual::matrices();
        }

        $cliente = $user->organizacion;

        return $cliente?->incluye(Licencia::DOCUMENTACION) === true
            ? array_filter(Manual::matrices(), $cliente->incluye(...), ARRAY_FILTER_USE_KEY)
            : [];
    }

    public function documento(Request $request, Documento $documento)
    {
        abort_unless($documento->loVe($request->user()), 404);
        abort_unless(Storage::exists($documento->ruta), 404, 'El archivo ya no está disponible.');

        return Storage::download($documento->ruta, (Str::slug($documento->titulo) ?: 'documento') . ".{$documento->extension}");
    }

    public function curso(Request $request, Curso $curso)
    {
        $user = $request->user();

        if ($user->esSuperadmin()) {
            return redirect()->route('plataforma.cursos.show', $curso);
        }
        abort_unless($curso->loVe($user), 404);

        $curso->load('sesiones.asistentes', 'documentos');

        return view('formacion.curso', [
            'curso'        => $curso,
            'inscritos'    => $curso->inscritos()->pluck('users.id')->all(),
            'personas'     => $user->esAdmin() ? User::orderBy('name')->get() : null,
            'certificados' => $curso->certificados()->vigentes()->get()->keyBy('user_id'),
            'asistencias'  => $curso->asistencias(),
        ]);
    }

    /** La lista entera de quienes van: marcar y desmarcar es lo mismo. */
    public function inscribir(Request $request, Curso $curso)
    {
        $user = $request->user();
        abort_unless($user->esAdmin(), 403);

        $datos = $request->validate(['personas' => 'nullable|array', 'personas.*' => 'integer']);

        $nuevas = DB::transaction(function () use ($curso, $datos) {
            // Dos personas inscribiendo a la vez no pueden pasarse del cupo.
            Curso::whereKey($curso->id)->lockForUpdate()->first();

            $antes = $curso->inscritos()->pluck('users.id')->all();
            // Quien ya tiene certificado se queda en la lista. User lleva el filtro del cliente.
            $fijas = $curso->certificados()->vigentes()->whereIn('user_id', $antes)->pluck('user_id')->all();
            $van   = User::whereIn('id', [...$datos['personas'] ?? [], ...$fijas])->pluck('id')->all();

            if ($curso->cupo !== null && count($van) > $curso->cupo) {
                throw ValidationException::withMessages(['personas' => "El curso es para {$curso->cupo} personas y has marcado " . count($van) . '.']);
            }

            $curso->inscritos()->sync($van);
            DB::table('curso_asistencias')->whereIn('curso_sesion_id', $curso->sesiones()->pluck('id'))->whereNotIn('user_id', $van)->delete();

            return array_diff($van, $antes);
        });

        Avisos::dar(User::whereIn('id', $nuevas)->get(), 'curso', "Te han inscrito en el curso «{$curso->titulo}».", route('formacion.curso', $curso, false));

        return back()->with('success', 'Lista guardada.');
    }

    public function tutoria(Request $request)
    {
        $user = $request->user();
        abort_if($user->esSuperadmin(), 403);

        $datos = $request->validate(['tema' => 'required|string|max:150', 'detalle' => 'nullable|string|max:2000']);
        Tutoria::create($datos + ['user_id' => $user->id]);

        Avisos::dar(User::withoutGlobalScopes()->where('role_id', User::ROL_SUPERADMIN)->get(), 'tutoria',
            "{$user->organizacion->nombre} pide una tutoría: {$datos['tema']}", route('plataforma.formacion', absolute: false));

        return redirect()->route('formacion.index')->with('success', 'Petición enviada. Te avisaremos cuando respondamos.');
    }
}
