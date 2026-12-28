<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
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
        $buscar = trim((string) $request->query('buscar', ''));
        $rol    = $request->query('rol');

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
                    $q->where('name', 'like', "%{$buscar}%")
                      ->orWhere('email', 'like', "%{$buscar}%");
                });
            })
            ->when($rol, fn($q) => $q->where('role_id', $rol))
            ->orderBy('name')
            ->paginate(10)
            // Sin esto, pasar de página pierde el filtro y el usuario cree que
            // la búsqueda no funciona.
            ->withQueryString();

        $roles = Role::where('id', '!=', User::ROL_SUPERADMIN)->orderBy('id')->get();

        return view('admin.users.index', compact('users', 'roles', 'buscar', 'rol'));
    }

    public function create()
    {
        $user = new User();
        $roles = $this->rolesAsignables($user);
        return view('admin.users.form', compact('roles', 'user'));
    }

    public function store(Request $request)
    {
        $validado = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:8'],
            'role_id'  => ['required', Rule::in($this->rolesAsignables(new User())->modelKeys())],
            'telefono' => ['nullable', 'string', 'max:20'],
        ]);

        $user = new User(Arr::except($validado, 'role_id'));
        // Asignación explícita: role_id no es mass-assignable a propósito.
        $user->role_id = $validado['role_id'];
        $user->save();

        return redirect()->route('admin.users.index')->with('success', 'Usuario creado correctamente');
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
            'email'    => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            // ✅ FIX: nullable + sometimes para que no falle si viene vacío
            'password' => ['nullable', 'sometimes', 'confirmed', 'min:8'],
            'role_id'  => ['required', Rule::in($this->rolesAsignables($user)->modelKeys())],
            'telefono' => ['nullable', 'string', 'max:20'],
        ]);

        // Si la contraseña viene vacía, se omite del update (no se sobreescribe)
        if (empty($validado['password'])) {
            unset($validado['password']);
        }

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

        $user->fill(Arr::except($validado, 'role_id'));
        $user->role_id = $validado['role_id'];
        $user->save();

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

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuario eliminado correctamente.');
    }
}
