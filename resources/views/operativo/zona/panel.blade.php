<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">
            {{ $zona->nombre }}
        </h2>
    </x-slot>

    <div class="py-6">
            <x-flash-exito />

            <x-pestanas-modulo :zona="$zona" activo="diagnostico" :progreso="$progreso" />

            <x-datos-zona :zona="$zona" :progreso="$progreso['diagnostico']" />

                <div id="zona-panel-matrices">
                    @if(array_filter($veredictos))
                        <x-diagnostico-zona :zona="$zona" :veredictos="$veredictos" />
                    @endif

                    <div class="xl:columns-2 xl:gap-6">
                    @foreach($estado->grupos() as $grupo)
                        <x-tarjeta :padding="false" class="mb-6 break-inside-avoid px-4 sm:px-6 pt-5 pb-2">
                            <h3 class="text-lg font-semibold text-gray-900 mb-3">{{ $grupo['titulo'] }}</h3>

                            @foreach($grupo['filas'] as $fila)
                                <x-fila-matriz :fila="$fila" :veredicto="$veredictos[$fila->clave] ?? null" :tarea="$tareas->get($fila->clave)" />
                            @endforeach
                        </x-tarjeta>
                    @endforeach
                    </div>
                </div>

    </div>
</x-app-layout>
