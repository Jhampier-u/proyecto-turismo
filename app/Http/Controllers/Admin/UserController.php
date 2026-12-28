<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\Mensaje;
use App\Models\Bitacora;
use App\Models\Invitacion;
use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\Correo;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * Los roles que un admin puede dar. Los admins los pone nuestro equipo, así
     * que el suyo solo se conserva en quien ya lo tiene.
     */
    private function rolesAsignables(User $user)
    {
        return Role::whereIn('id', match (true) {
            $user->is(Auth::user()) => [User::ROL_ADMIN],
            $user->esAdmin()        => [User::ROL_ADMIN, User::ROL_JEFE, User::ROL_EQUIPO],
            default                 => [User::ROL_JEFE, User::ROL_EQUIPO],
        })->orderBy('id')->get();
    }

    public function index(Request $request)
    {
        $buscar = $this->filtro($request, 'buscar');
        $rol    = $this->filtroId($request, 'rol');
        $zona   = $this->filtroId($request, 'zona', 'sin');

        // Un admin no lleva zonas: contarlo aquí avisaría de algo que no falta.
        $sinZona = fn($q) => $q->whereIn('role_id', [User::ROL_JEFE, User::ROL_EQUIPO])
            ->doesntHave('zonasComoJefe')->doesntHave('zonasComoEquipo');

        $users = User::with('role')
            // Las zonas se cargan por adelantado: la vista las pinta en cada
            // fila, y sin esto serían dos consultas por usuario listado.
            //
            // jefe_user_id va en la lista de columnas aunque no se muestre: al
            // seleccionar columnas sueltas en un hasMany hay que traer la clave
            // foránea, o Eloquent no puede emparejar cada zona con su usuario y
            // la relación vuelve vacía sin dar ningún error.
            ->with(['zonasComoJefe:id,nombre,jefe_user_id', 'zonasComoEquipo:id,nombre'])
            ->when($buscar !== '', function ($q) use ($buscar) {
                // El paréntesis importa: sin él, el orWhere se saldría del
                // filtro de rol y devolvería usuarios de cualquier rol.
                $q->where(function ($q) use ($buscar) {
                    $q->whereLike('name', "%{$buscar}%")
                      ->orWhereLike('email', "%{$buscar}%");
                });
            })
            ->when($rol !== '', fn($q) => $q->where('role_id', $rol))
            ->when($zona === 'sin', $sinZona)
            ->when($zona !== '' && $zona !== 'sin', fn($q) => $q->where(fn($q) => $q
                ->whereHas('zonasComoJefe', fn($q) => $q->where('zonas.id', $zona))
                ->orWhereHas('zonasComoEquipo', fn($q) => $q->where('zonas.id', $zona))))
            ->orderBy('name')->orderBy('id')
            ->paginate(10)
            // Sin esto, pasar de página pierde el filtro y el usuario cree que
            // la búsqueda no funciona.
            ->withQueryString();

        $roles = Role::where('id', '!=', User::ROL_SUPERADMIN)->orderBy('id')->get();

        return view('admin.users.index', compact('users', 'roles', 'buscar', 'rol') + [
            // No «zona»: la vista recorre zonas con ese nombre y la pisaría.
            'deZona'       => $zona,
            'zonas'        => Zona::orderBy('nombre')->orderBy('id')->pluck('nombre', 'id'),
            'cifras'       => [
                'total'    => User::count(),
                'jefes'    => User::where('role_id', User::ROL_JEFE)->count(),
                'equipo'   => User::where('role_id', User::ROL_EQUIPO)->count(),
                'sin_zona' => User::where($sinZona)->count(),
            ],
            'invitaciones' => Invitacion::pendientes()->where('role_id', '!=', User::ROL_ADMIN)->with(['zona', 'role'])->get(),
            'sinJefe'      => Zona::whereNull('jefe_user_id')->orderBy('nombre')->get(),
        ]);
    }

    public function edit(User $user)
    {
        $roles = $this->rolesAsignables($user);
        return view('admin.users.form', compact('roles', 'user'));
    }

    public function update(Request $request, User $user)
    {
        $validado = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            // El propio se cambia en «Mi cuenta», que lo confirma antes.
            'email'    => $user->is(Auth::user())
                ? ['required', Rule::in([$user->email])]
                : ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role_id'  => ['required', Rule::in($this->rolesAsignables($user)->modelKeys())],
            'telefono' => ['nullable', 'string', 'max:20'],
        ]);

        // Quien valida es el jefe con rol de jefe: quitárselo mientras dirige
        // una zona la deja sin nadie que pueda hacerlo.
        if ($user->esJefe() && Role::whereKey($validado['role_id'])->value('nombre') !== 'jefe_zona') {
            $zonas = $user->zonasComoJefe()->orderBy('nombre')->pluck('nombre');

            if ($zonas->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'role_id' => 'Dirige ' . $zonas->join(', ', ' y ') . '. '
                        . ($zonas->count() === 1 ? 'Asígnale' : 'Asígnales') . ' antes otro jefe.',
                ]);
            }
        }

        $anterior = $user->email;
        $user->fill(Arr::except($validado, 'role_id'));
        // Asignación explícita: role_id no es mass-assignable a propósito.
        $user->role_id = $validado['role_id'];
        $cambiaRol = $user->isDirty('role_id');

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
            $user->email_pendiente   = null;
            Bitacora::anotar($user->organizacion_id, Auth::user(), "Cambió el correo de {$user->name}");
            Correo::enviar($anterior, new Mensaje('Tu correo ha cambiado', [
                'Quien administra tu organización ha cambiado el correo de tu cuenta. Si no lo esperabas, pregúntale.',
            ]));
        }
        $user->save();

        if ($cambiaRol) {
            // Las tareas son del equipo: con otro rol ya no las vería.
            $user->tareas()->delete();
            Bitacora::anotar($user->organizacion_id, Auth::user(), "Cambió el rol de {$user->name} a " . mb_strtolower($user->role()->first()->etiqueta()));
        }

        return redirect()->route('admin.users.index')->with('success', 'Usuario actualizado correctamente');
    }

    public function destroy(User $user)
    {
        if (Auth::id() === $user->id) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        try {
            $user->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'No se pudo eliminar el usuario porque tiene registros asociados.');
        }

        if ($user->foto_path !== null) {
            Storage::delete($user->foto_path);
        }
        Bitacora::anotar($user->organizacion_id, Auth::user(), "Eliminó la cuenta de {$user->name}");

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuario eliminado correctamente.');
    }
}
