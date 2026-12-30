<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Curso;
use App\Models\CursoSesion;
use App\Models\Organizacion;
use App\Models\User;
use App\Servicios\Avisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CursoController extends Controller
{
    public const MAX_SESIONES = 30;

    private function validar(Request $request, ?Curso $curso = null): array
    {
        $inscritos = $curso?->inscritos()->count() ?? 0;

        return $request->validate([
            // Un curso no cambia de cliente: su gente ya está inscrita.
            'organizacion_id'   => [$curso ? 'exclude' : 'required', 'integer', 'exists:organizaciones,id'],
            'titulo'            => ['required', 'string', 'max:150'],
            'descripcion'       => ['nullable', 'string', 'max:2000'],
            'modalidad'         => ['required', Rule::in(array_keys(Curso::MODALIDADES))],
            'lugar'             => ['nullable', 'string', 'max:500', Rule::when($request->input('modalidad') === 'linea', 'url:http,https')],
            'horas'             => ['required', 'integer', 'min:1', 'max:999'],
            'cupo'              => ['nullable', 'integer', 'min:' . max(1, $inscritos), 'max:999'],
            'asistencia_minima' => ['required', 'integer', 'min:1', 'max:100'],
            'sesiones'          => ['required', 'array', 'min:1', 'max:' . self::MAX_SESIONES],
            'sesiones.*.id'     => ['nullable', 'integer'],
            'sesiones.*.fecha'  => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'sesiones.*.desde'  => ['required', 'date_format:H:i'],
            'sesiones.*.hasta'  => ['required', 'date_format:H:i', 'after:sesiones.*.desde'],
        ], [
            'cupo.min'               => $inscritos > 0 ? "Ya hay {$inscritos} " . ($inscritos === 1 ? 'persona inscrita.' : 'personas inscritas.') : 'Tiene que ser al menos 1.',
            'lugar.url'              => 'En un curso en línea tiene que ser un enlace que empiece por https://',
            'sesiones.required'      => 'Pon al menos una sesión.',
            'sesiones.*.fecha.*'     => 'Pon una fecha.',
            'sesiones.*.desde.*'     => 'Pon la hora.',
            'sesiones.*.hasta.after' => 'Tiene que terminar después de empezar.',
            'sesiones.*.hasta.*'     => 'Pon la hora.',
        ]);
    }

    public function create(Request $request)
    {
        return view('plataforma.formacion.form', [
            'curso'    => new Curso(),
            'clientes' => Organizacion::where('activa', true)->orderBy('nombre')->pluck('nombre', 'id'),
            'elegido'  => $this->filtroId($request, 'cliente'),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        $curso = DB::transaction(function () use ($datos) {
            $curso = new Curso($datos);
            $curso->organizacion_id = $datos['organizacion_id'];
            $curso->save();
            $this->guardarSesiones($curso, $datos['sesiones']);

            return $curso;
        });

        Avisos::dar($curso->organizacion->administradores()->get(), 'curso', "Nuevo curso: «{$curso->titulo}». Elige quién va a ir.", route('formacion.curso', $curso, false));

        return redirect()->route('plataforma.cursos.show', $curso)->with('success', 'Curso creado. Avisamos al cliente para que inscriba a su gente.');
    }

    public function show(Curso $curso)
    {
        $curso->load('organizacion', 'sesiones.asistentes', 'documentos');

        return view('plataforma.formacion.curso', [
            'curso'         => $curso,
            'inscritos'     => $curso->inscritos()->get(),
            'asistencias'   => $curso->asistencias(),
            'certificados'  => $curso->certificados()->vigentes()->get()->keyBy('user_id'),
            'porCertificar' => $curso->porCertificar(),
        ]);
    }

    public function edit(Curso $curso)
    {
        return view('plataforma.formacion.form', ['curso' => $curso, 'clientes' => collect(), 'elegido' => '']);
    }

    public function update(Request $request, Curso $curso)
    {
        $datos  = $this->validar($request, $curso);
        $fechas = fn () => $curso->sesiones()->get()->map(fn (CursoSesion $s) => $s->texto())->all();
        $antes  = [$fechas(), $curso->lugar];

        DB::transaction(function () use ($curso, $datos) {
            $curso->update($datos);
            $this->guardarSesiones($curso, $datos['sesiones']);
        });

        if ($antes !== [$fechas(), $curso->lugar]) {
            Avisos::dar($curso->inscritos()->get(), 'curso', "Cambiaron las fechas o el lugar del curso «{$curso->titulo}».", route('formacion.curso', $curso, false));
        }

        return redirect()->route('plataforma.cursos.show', $curso)->with('success', 'Cambios guardados.');
    }

    /** Las que siguen conservan su id, y con él su asistencia. */
    private function guardarSesiones(Curso $curso, array $sesiones): void
    {
        $actuales = $curso->sesiones()->withCount('asistentes')->get()->keyBy('id');
        $siguen   = array_intersect(array_column($sesiones, 'id'), $actuales->keys()->all());

        foreach ($actuales->except($siguen) as $sobra) {
            if ($sobra->asistentes_count > 0) {
                throw ValidationException::withMessages(['sesiones' => "La sesión del {$sobra->fecha->format('d/m/Y')} tiene asistencia registrada: no se puede quitar."]);
            }
            $sobra->delete();
        }

        foreach ($sesiones as $datos) {
            $sesion = $actuales->pull($datos['id'] ?? 0) ?? $curso->sesiones()->make();
            $sesion->fill($datos)->save();
        }
    }

    public function destroy(Curso $curso)
    {
        if ($curso->certificados()->exists()) {
            return back()->with('error', 'Este curso tiene certificados emitidos: no se puede borrar.');
        }

        $rutas = $curso->documentos()->pluck('ruta')->all();
        $curso->delete();
        Storage::delete($rutas);

        return redirect()->route('plataforma.formacion')->with('success', 'Curso borrado.');
    }

    public function asistencia(Request $request, Curso $curso)
    {
        $datos     = $request->validate(['asistencia' => 'nullable|array', 'asistencia.*' => 'array', 'asistencia.*.*' => 'integer']);
        $inscritos = $curso->inscritos()->pluck('users.id')->all();

        DB::transaction(function () use ($curso, $datos, $inscritos) {
            foreach ($curso->sesiones as $sesion) {
                $sesion->asistentes()->sync(array_intersect($inscritos, $datos['asistencia'][$sesion->id] ?? []));
            }
        });

        return back()->with('success', 'Asistencia guardada.');
    }

    public function certificar(Curso $curso)
    {
        $personas = DB::transaction(function () use ($curso) {
            // Pulsado dos veces no emite dos certificados a la misma persona.
            Curso::whereKey($curso->id)->lockForUpdate()->first();
            $personas = $curso->porCertificar();

            foreach ($personas as $persona) {
                $curso->certificados()->create([
                    'user_id' => $persona->id, 'nombre' => $persona->name,
                    'organizacion_id' => $curso->organizacion_id, 'organizacion' => $curso->organizacion->nombre,
                    'curso' => $curso->titulo, 'modalidad' => $curso->modalidad, 'horas' => $curso->horas,
                    'desde' => $curso->sesiones->first()->fecha, 'hasta' => $curso->sesiones->last()->fecha,
                ]);
            }

            return $personas;
        });

        if ($personas->isEmpty()) {
            return back()->with('error', 'Nadie cumple todavía lo necesario para el certificado.');
        }

        Avisos::dar($personas, 'curso', "Ya puedes descargar tu certificado de «{$curso->titulo}».", route('formacion.curso', $curso, false));
        $n = $personas->count();

        return back()->with('success', $n === 1 ? '1 certificado emitido.' : "{$n} certificados emitidos.");
    }
}
