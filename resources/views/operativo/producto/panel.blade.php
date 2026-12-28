<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" actual="Producto" />
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-2xl text-gray-900 leading-tight">{{ $zona->nombre }}</h2>
            {{-- La ficha solo lleva lo validado: sin nada, saldría vacía. --}}
            @if($hayValidadas)
                <div class="flex flex-wrap gap-3">
                    <x-boton :href="route('operativo.zona.excel', $zona->id)" variante="secundario">Descargar Excel</x-boton>
                    <x-boton :href="route('operativo.producto.ficha', $zona->id)">Descargar ficha (PDF)</x-boton>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
            <x-flash-exito />

            <x-pestanas-modulo :zona="$zona" activo="producto" :progreso="$progreso" />

            <x-datos-zona :zona="$zona" :progreso="$progreso['producto']" />

                <div>
                    <div class="xl:columns-2 xl:gap-6">
                    @foreach($grupos as $grupo)
                        <x-tarjeta :padding="false" class="mb-6 break-inside-avoid px-4 sm:px-6 pt-5 pb-2">
                            <h3 class="text-lg font-semibold text-gray-900 mb-3">{{ $grupo['titulo'] }}</h3>

                            @foreach($grupo['filas'] as $fila)
                                <x-fila-matriz :fila="$fila" :veredicto="$veredictos[$fila->clave]" :tarea="$tareas->get($fila->clave)" />
                            @endforeach
                        </x-tarjeta>
                    @endforeach
                    </div>
                </div>
    </div>
</x-app-layout>
