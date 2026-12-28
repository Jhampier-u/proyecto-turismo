<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Models\Invitacion;
use App\Models\Organizacion;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\EstadoProducto;
use App\Servicios\EstadoZona;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Los clientes, vistos por nuestro equipo: cuánto avanzan, no qué responden. */
class ClienteController extends Controller
{
    private function validar(Request $request, ?Organizacion $cliente = null): array
    {
        return $request->validate([
            'nombre'            => ['required', 'string', 'max:150', Rule::unique('organizaciones')->ignore($cliente)],
            'tipo'              => ['required', Rule::in(array_keys(Organizacion::TIPOS))],
            'ruc'               => ['nullable', 'digits:13', Rule::unique('organizaciones')->ignore($cliente)],
            'contacto_nombre'   => ['nullable', 'string', 'max:150'],
            'contacto_email'    => ['nullable', 'email', 'max:255'],
            'contacto_telefono' => ['nullable', 'string', 'max:20'],
        ], [
            'nombre.unique' => 'Ya hay un cliente con ese nombre.',
            'ruc.unique'    => 'Ya hay un cliente con ese RUC.',
            'ruc.digits'    => 'El RUC tiene 13 cifras.',
        ]);
    }

    public function index(Request $request)
    {
        $buscar = $this->filtro($request, 'buscar');

        $clientes = Organizacion::with('licencia')->withCount(['usuarios', 'administradores', 'zonas'])
            ->when($buscar !== '', fn ($q) => $q->whereLike('nombre', "%{$buscar}%"))
            ->orderBy('nombre')->paginate(10)->withQueryString();

        $zonas    = Zona::whereIn('organizacion_id', $clientes->modelKeys())->get();
        $progreso = EstadoZona::progresoDe($zonas);

        // Las matrices de Diagnóstico validadas, sumadas por cliente.
        $avance = $zonas->groupBy('organizacion_id')->map(fn ($suyas) => [
            'hechas' => $suyas->sum(fn (Zona $z) => $progreso[$z->id]['hechas']),
            'total'  => $suyas->sum(fn (Zona $z) => $progreso[$z->id]['total']),
        ]);

        return view('plataforma.clientes.index', compact('clientes', 'avance', 'buscar'));
    }

    public function create()
    {
        return view('plataforma.clientes.form', ['cliente' => new Organizacion()]);
    }

    public function store(Request $request)
    {
        $cliente = Organizacion::create($this->validar($request));

        return redirect()->route('plataforma.clientes.licencia', $cliente)
            ->with('success', 'Cliente creado. Ponle su licencia; después podrás invitar a quien lo administra.');
    }

    public function show(Organizacion $cliente)
    {
        $zonas = $cliente->zonas()->with('jefe')->orderBy('nombre')->get();

        return view('plataforma.clientes.show', [
            'cliente'         => $cliente->loadCount('usuarios'),
            'administradores' => $cliente->administradores()->get(),
            'invitaciones'    => Invitacion::pendientes()->where('organizacion_id', $cliente->id)->where('role_id', User::ROL_ADMIN)->get(),
            'zonas'           => $zonas,
            'progreso'        => EstadoZona::progresoDe($zonas),
            'producto'        => EstadoProducto::progresoDe($zonas),
            'soporte'         => $cliente->soporteAbierto(),
        ]);
    }

    public function edit(Organizacion $cliente)
    {
        return view('plataforma.clientes.form', compact('cliente'));
    }

    public function update(Request $request, Organizacion $cliente)
    {
        $cliente->update($this->validar($request, $cliente));

        return redirect()->route('plataforma.clientes.show', $cliente)->with('success', 'Datos guardados.');
    }

    public function estado(Request $request, Organizacion $cliente)
    {
        $cliente->activa = $request->validate(['activa' => 'required|boolean'])['activa'];
        $cliente->save();
        Bitacora::anotar($cliente->id, $request->user(), $cliente->activa ? 'Reactivó el acceso' : 'Suspendió el acceso');

        return back()->with('success', $cliente->activa ? 'Acceso reactivado.' : 'Acceso suspendido. Sus datos se conservan.');
    }
}
