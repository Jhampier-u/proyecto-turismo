<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('admin.users.index')" a="Usuarios" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">
            Editar Usuario: {{ $user->name }}
        </h2>
    </x-slot>

    <div class="py-6">
            <x-tarjeta class="overflow-hidden">

                <form method="POST" action="{{ route('admin.users.update', $user) }}">
                    @csrf
                    @method('PUT')

                    <div class="grid sm:grid-cols-2 gap-x-6 gap-y-5">
                    <div>
                        <label for="name" class="block text-sm text-gray-700 mb-2">Nombre Completo</label>
                        <input type="text" name="name" id="name" class="w-full border-gray-300 rounded-md shadow-sm text-base" 
                               value="{{ old('name', $user->name) }}" required>
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <label for="email" class="block text-sm text-gray-700 mb-2">Correo Electrónico</label>
                        <input type="email" name="email" id="email" class="w-full border-gray-300 rounded-md shadow-sm text-base" 
                               value="{{ old('email', $user->email) }}" required @readonly($user->is(auth()->user()))>
                        @if($user->is(auth()->user()))<p class="text-sm text-gray-500 mt-1.5">El tuyo se cambia en «Mi cuenta».</p>@endif
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div>
                        <label for="role_id" class="block text-sm text-gray-700 mb-2">Rol del Usuario</label>
                        <select name="role_id" id="role_id" class="w-full border-gray-300 rounded-md shadow-sm text-base">
                            <option value="" disabled {{ old('role_id', $user->role_id) ? '' : 'selected' }}>Selecciona un rol</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" {{ old('role_id', $user->role_id) == $role->id ? 'selected' : '' }}>
                                    {{ $role->etiqueta() }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('role_id')" class="mt-2" />
                    </div>

                    <div>
                        <label for="telefono" class="block text-sm text-gray-700 mb-2">Teléfono</label>
                        <input type="text" name="telefono" id="telefono" class="w-full border-gray-300 rounded-md shadow-sm text-base" 
                               value="{{ old('telefono', $user->telefono) }}">
                    </div>

                    @unless($user->is(auth()->user()))
                        <p class="sm:col-span-2 text-sm text-gray-500">Si olvidó su contraseña, puede recuperarla desde la pantalla de inicio de sesión.</p>
                    @endunless
                    </div>

                    <div class="flex items-center justify-end mt-6">
                        <a href="{{ route('admin.users.index') }}" class="text-base text-gray-600 hover:text-gray-900 mr-4">Cancelar</a>
                        <x-boton>
                            Actualizar Usuario
                        </x-boton>
                    </div>
                </form>

            </x-tarjeta>
    </div>
</x-app-layout>