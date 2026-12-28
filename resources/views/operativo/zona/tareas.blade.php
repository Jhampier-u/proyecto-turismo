<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" actual="Tareas" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Repartir tareas</h2>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />

        @if($equipo->isEmpty())
            <x-tarjeta>
                <p class="text-base text-gray-700">Todavía no hay nadie en el equipo de esta zona.</p>
                <x-boton :href="route('mi-equipo.index')" class="mt-4">Ir a «Mi equipo»</x-boton>
            </x-tarjeta>
        @else
            <form method="POST" action="{{ route('operativo.tareas.store', $zona->id) }}"
                  x-data="{ marcadas: @js(array_values(array_filter((array) old('matrices', []), 'is_string'))) }"
                  class="grid gap-6 items-start lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_24rem]">
                @csrf

                <div>
                <div class="grid gap-6 items-start {{ count($modulos) > 1 ? 'xl:grid-cols-2' : '' }}">
                    @foreach($modulos as $modulo => $filas)
                        <x-tarjeta :padding="false" class="px-4 sm:px-6 pt-5 pb-2">
                            <fieldset>
                                <legend class="text-lg font-semibold text-gray-900 mb-3">{{ $modulo }}</legend>
                                @foreach($filas as $fila)
                                    @php $tarea = $tareas->get($fila->clave); $validada = $fila->estado === 'validada'; @endphp
                                    <label class="flex items-start gap-3 py-3 border-t border-gray-200 {{ $validada ? '' : 'cursor-pointer' }}">
                                        <input type="checkbox" name="matrices[]" value="{{ $fila->clave }}" x-model="marcadas" @disabled($validada)
                                               class="mt-1 h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 disabled:bg-gray-100">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-base {{ $validada ? 'text-gray-500' : 'text-gray-900' }}">{{ $fila->nombre }}</span>
                                            @if($validada)
                                                <span class="block text-sm text-gray-500">Validada</span>
                                            @elseif($tarea)
                                                <span class="block text-sm {{ $tarea->atrasada() ? 'text-red-700' : 'text-gray-600' }}">{{ $tarea->user->name }}{{ $tarea->vence_el ? ', ' . mb_strtolower($tarea->plazo()) : '' }}</span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </fieldset>
                        </x-tarjeta>
                    @endforeach
                </div>
                    {{-- En el teléfono el panel queda al final de la lista: esto lleva hasta él. --}}
                    <div x-show="marcadas.length > 0" x-cloak class="lg:hidden sticky bottom-4 mt-4 flex justify-end pointer-events-none">
                        <x-boton href="#asignar" class="pointer-events-auto shadow-lg" x-text="'Asignar ' + marcadas.length">Asignar</x-boton>
                    </div>
                </div>

                <x-tarjeta id="asignar" class="space-y-5 scroll-mt-4 lg:sticky lg:top-6">
                    <p class="text-base text-gray-900" aria-live="polite" x-text="marcadas.length === 0 ? 'Marca las matrices que quieras asignar.' : (marcadas.length === 1 ? '1 matriz marcada' : marcadas.length + ' matrices marcadas')">Marca las matrices que quieras asignar.</p>
                    <x-input-error :messages="$errors->get('matrices')" />

                    <div x-show="marcadas.length > 0" x-cloak class="space-y-5">
                        <div>
                            <label for="user_id" class="block text-sm text-gray-700 mb-2">Persona</label>
                            <select id="user_id" name="user_id" x-bind:required="marcadas.length > 0" class="w-full border-gray-300 rounded-md shadow-sm text-base focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">Elige…</option>
                                @foreach($equipo as $persona)
                                    <option value="{{ $persona->id }}" @selected((string) old('user_id') === (string) $persona->id)>{{ $persona->name }}</option>
                                @endforeach
                                @if($tareas->isNotEmpty())<option value="nadie">Nadie: quitar la tarea</option>@endif
                            </select>
                            <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
                        </div>
                        <x-campo nombre="vence_el" etiqueta="Fecha límite (opcional)" tipo="date" :min="\App\Models\Tarea::hoy()->toDateString()" />
                        <x-campo nombre="nota" etiqueta="Nota (opcional)" maxlength="500" autocomplete="off" />
                        <x-boton class="w-full">Guardar</x-boton>
                    </div>
                </x-tarjeta>
            </form>
        @endif
    </div>
</x-app-layout>
