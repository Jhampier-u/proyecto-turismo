<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('operativo.dashboard')" a="Mis Zonas" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Mi equipo</h2>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />
        <x-enlace-invitacion />

        @if($zonas->isEmpty())
            <x-tarjeta>
                <p class="text-base text-gray-700">Cuando te asignen una zona, aquí elegirás quién trabaja en ella.</p>
            </x-tarjeta>
        @endif

        <div class="grid gap-6 xl:grid-cols-2 items-start">
            @foreach($zonas as $zona)
                @php $disponibles = $personas->diff($zona->equipo); @endphp
                <x-tarjeta data-zona="{{ $zona->id }}">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-lg font-semibold text-gray-900">
                            <a href="{{ route('operativo.zona.panel', $zona->id) }}" class="hover:underline">{{ $zona->nombre }}</a>
                        </h3>
                        @if($zona->equipo->isNotEmpty())
                            <x-boton :href="route('operativo.tareas.index', $zona->id)" variante="secundario" tamano="compacto">Repartir tareas</x-boton>
                        @endif
                    </div>

                    @if($zona->equipo->isEmpty())
                        <p class="text-sm text-gray-600">Todavía no hay nadie en esta zona.</p>
                    @else
                        <ul class="divide-y divide-gray-200">
                            @foreach($zona->equipo as $persona)
                                <li class="py-3 flex items-center justify-between gap-4">
                                    <x-avatar :user="$persona" />
                                    <div class="min-w-0 flex-1">
                                        <p class="text-base text-gray-900">{{ $persona->name }}</p>
                                        <p class="text-sm text-gray-600 [overflow-wrap:anywhere]">{{ collect([$persona->email, $persona->telefono])->filter()->join(' · ') }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('mi-equipo.destroy', [$zona, $persona]) }}"
                                          data-confirmar="Dejará de ver esta zona. Lo que ya llenó se conserva."
                                          data-confirmar-titulo="¿Retirar a {{ $persona->name }}?"
                                          data-confirmar-boton="Retirar"
                                          data-confirmar-peligro>
                                        @csrf @method('DELETE')
                                        <x-boton variante="secundario" tamano="compacto">Retirar</x-boton>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <x-invitaciones-pendientes :invitaciones="$invitaciones->get($zona->id, collect())" class="mt-4 border-t border-gray-200 pt-4" />

                    <div class="mt-4 border-t border-gray-200 pt-4">
                        @if($disponibles->isNotEmpty())
                            <form method="POST" action="{{ route('mi-equipo.store', $zona) }}" class="flex flex-wrap gap-3">
                                @csrf
                                <select name="user_id" aria-label="Persona para {{ $zona->nombre }}" required
                                        class="flex-1 min-w-48 text-base border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Elige a una persona…</option>
                                    @foreach($disponibles as $persona)
                                        <option value="{{ $persona->id }}">{{ $persona->name }}</option>
                                    @endforeach
                                </select>
                                <x-boton>Añadir</x-boton>
                            </form>
                            <x-input-error :messages="$errors->getBag('zona' . $zona->id)->get('user_id')" class="mt-2 mb-4" />
                        @endif

                        <form method="POST" action="{{ route('mi-equipo.invitar', $zona) }}" class="flex flex-wrap gap-3 {{ $disponibles->isNotEmpty() ? 'mt-3' : '' }}">
                            @csrf
                            <input type="email" name="email" required maxlength="255" autocomplete="off" placeholder="Invitar por correo"
                                   aria-label="Correo para invitar a {{ $zona->nombre }}"
                                   value="{{ $errors->getBag('invitar' . $zona->id)->any() ? old('email') : '' }}"
                                   class="flex-1 min-w-48 text-base border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                            <x-boton variante="secundario">Invitar</x-boton>
                        </form>
                        <x-input-error :messages="$errors->getBag('invitar' . $zona->id)->get('email')" class="mt-2" />
                    </div>
                </x-tarjeta>
            @endforeach
        </div>
    </div>
</x-app-layout>
