<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('admin.dashboard')" a="Panel de administración" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Gestión de Usuarios</h2>
    </x-slot>

    <div class="py-6">
            <x-flash-exito />
            <x-enlace-invitacion />

            <x-tarjeta class="mb-6">
                <h3 class="text-lg font-semibold text-gray-900">Invitar a un jefe de zona</h3>
                <p class="mt-1 text-sm text-gray-600">Al equipo de campo lo invita cada jefe desde «Mi equipo».</p>
                <form method="POST" action="{{ route('admin.invitaciones.jefe') }}" class="mt-4 grid sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto] gap-x-6 gap-y-5 items-start">
                    @csrf
                    <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" required autocomplete="off" />
                    <div>
                        <label for="zona_id" class="block text-sm text-gray-700 mb-2">Zona (opcional)</label>
                        <select id="zona_id" name="zona_id" @disabled($sinJefe->isEmpty()) class="w-full border-gray-300 rounded-md shadow-sm text-base disabled:bg-gray-50 disabled:text-gray-500">
                            <option value="">{{ $sinJefe->isEmpty() ? 'Todas tienen jefe' : 'Sin zona por ahora' }}</option>
                            @foreach($sinJefe as $zona)
                                <option value="{{ $zona->id }}" @selected((string) old('zona_id') === (string) $zona->id)>{{ $zona->nombre }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('zona_id')" class="mt-2" />
                    </div>
                    <div class="flex justify-end sm:col-span-2 lg:col-span-1 lg:pt-7"><x-boton>Invitar</x-boton></div>
                </form>
                <x-invitaciones-pendientes :invitaciones="$invitaciones" con-rol class="mt-5 border-t border-gray-200 pt-4" />
            </x-tarjeta>

            <x-tarjeta :padding="false" class="overflow-hidden">
                <div class="p-6 text-gray-900">

                    <form method="GET" action="{{ route('admin.users.index') }}"
                          class="flex flex-wrap gap-3 mb-6">
                        <input type="search" name="buscar" value="{{ $buscar }}"
                               placeholder="Buscar por nombre o correo"
                               class="flex-1 min-w-64 text-base border-gray-300 rounded-lg shadow-sm
                                      focus:ring-indigo-500 focus:border-indigo-500">

                        <select name="rol"
                                class="text-base border-gray-300 rounded-lg shadow-sm
                                       focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">Todos los roles</option>
                            @foreach($roles as $unRol)
                                <option value="{{ $unRol->id }}" @selected((string) $rol === (string) $unRol->id)>
                                    {{ $unRol->etiqueta() }}
                                </option>
                            @endforeach
                        </select>

                        <x-boton>
                            Buscar
                        </x-boton>

                        @if($buscar !== '' || $rol)
                            <x-boton :href="route('admin.users.index')" variante="secundario">
                                Limpiar
                            </x-boton>
                        @endif
                    </form>

                    <x-tabla-desplazable>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Nombre</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Correo electrónico</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Rol</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Teléfono</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Zonas</th>
                                    <th class="px-6 py-3 text-right text-sm font-medium text-gray-600">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($users as $user)
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3 text-base text-gray-900"><x-avatar :user="$user" /> {{ $user->name }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-base text-gray-600">{{ $user->email }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($user->esAdmin())
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-sm bg-blue-100 text-blue-800">Administrador</span>
                                        @elseif($user->esJefe())
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-sm bg-purple-100 text-purple-800">Jefe de zona</span>
                                        @elseif($user->esEquipo())
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-sm bg-teal-100 text-teal-800">Equipo de campo</span>
                                        @else
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-sm bg-gray-100 text-gray-800">Sin rol</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-base text-gray-600">
                                        {{ $user->telefono ?? '—' }}
                                    </td>

                                    <td class="px-6 py-4">
                                        @php
                                            // Un usuario es jefe de unas zonas o miembro del equipo de
                                            // otras, nunca las dos cosas por rol, pero se juntan por si
                                            // alguna vez cambia de rol conservando asignaciones.
                                            $suyas = $user->zonasComoJefe->merge($user->zonasComoEquipo);

                                            $sinJefe = match ($user->zonasComoJefe->count()) {
                                                0       => '',
                                                1       => ' La zona que dirige se quedará sin jefe y nadie podrá validar sus matrices.',
                                                default => " Las {$user->zonasComoJefe->count()} zonas que dirige se quedarán sin jefe y nadie podrá validar sus matrices.",
                                            };
                                        @endphp

                                        @if($suyas->isEmpty())
                                            <span class="text-sm text-gray-400">Sin zonas</span>
                                        @else
                                            <div class="flex min-w-40 flex-wrap gap-1">
                                                @foreach($suyas as $zona)
                                                    <span class="text-sm bg-gray-100 text-gray-700 px-2.5 py-0.5 rounded-lg">
                                                        {{ $zona->nombre }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                        <div class="flex justify-end items-center gap-2">
                                            
                                            <x-boton :href="route('admin.users.edit', $user)" variante="secundario" tamano="compacto">Editar</x-boton>

                                            @unless($user->is(auth()->user()))
                                                <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                                                      data-confirmar="Perderá el acceso a la aplicación.{{ $sinJefe }} Esta acción no se puede deshacer."
                                                      data-confirmar-titulo="¿Eliminar a {{ $user->name }}?"
                                                      data-confirmar-boton="Eliminar"
                                                      data-confirmar-peligro>
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-boton variante="secundario" tamano="compacto" class="text-red-700">Eliminar</x-boton>
                                                </form>
                                            @endunless

                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </x-tabla-desplazable>

                    <div class="mt-4">
                        {{ $users->links() }}
                    </div>

                </div>
            </x-tarjeta>
    </div>
</x-app-layout>