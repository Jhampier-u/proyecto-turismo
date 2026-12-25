<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" actual="Producto" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">{{ $zona->nombre }}</h2>
    </x-slot>

    <div class="py-6 sm:py-8">
            <x-flash-exito />

            <x-pestanas-modulo :zona="$zona" activo="producto" :progreso="$progreso" />

            <div class="lg:grid lg:grid-cols-[280px_1fr] lg:gap-6 lg:items-start">

                <x-panel-lateral-zona :zona="$zona" :papel="$papel" :progreso="$progreso['producto']" />

                <div class="lg:min-w-0">
                    {{-- La ficha solo lleva lo validado: sin nada, saldría vacía. --}}
                    @if($hayValidadas)
                        <x-tarjeta class="mb-6">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900">Ficha de Producto</h3>
                                    <p class="text-sm text-gray-600">Los resultados de lo que ya está validado, para imprimir o compartir.</p>
                                </div>
                                <x-boton :href="route('operativo.producto.ficha', $zona->id)">Descargar ficha (PDF)</x-boton>
                            </div>
                        </x-tarjeta>
                    @endif

                    @foreach($grupos as $grupo)
                        <x-tarjeta :padding="false" class="mb-6 px-4 sm:px-6 pt-5 pb-2">
                            <h3 class="text-lg font-semibold text-gray-900 mb-3">{{ $grupo['titulo'] }}</h3>

                            @foreach($grupo['filas'] as $fila)
                                <x-fila-matriz :fila="$fila" :veredicto="$veredictos[$fila->clave]" />
                            @endforeach
                        </x-tarjeta>
                    @endforeach
                </div>
            </div>
    </div>
</x-app-layout>
