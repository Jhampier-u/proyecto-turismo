<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">
            {{ $zona->nombre }}
        </h2>
    </x-slot>

    <div class="py-6 sm:py-8">
            <x-flash-exito />

            <x-pestanas-modulo :zona="$zona" activo="diagnostico" :progreso="$progreso" />

            {{-- ═══ DOS COLUMNAS ═════════════════════════════════════════════════
                 El panel lateral va PRIMERO en el DOM -280px, fijo- y la columna
                 principal después -1fr-: mismo mecanismo que ya usan los ocho
                 formularios de matriz (lg:grid lg:grid-cols-[1fr_256px]), con el
                 aside al revés porque aquí es la columna principal la que crece.

                 Por debajo de lg no hay grid: las dos partes se apilan en el
                 mismo orden del DOM, que es el que la página ya tenía en una
                 sola columna -el panel de identidad, primero-. No hace falta
                 esconder nada en móvil: a diferencia de
                 <x-barra-lateral-formulario>, cuyo botón de guardar está
                 duplicado más abajo en el formulario, aquí no hay ningún otro
                 sitio de la pantalla que repita esta información. --}}
            <div class="lg:grid lg:grid-cols-[280px_1fr] lg:gap-6 lg:items-start">

                <x-panel-lateral-zona :zona="$zona" :papel="$estado->papel()" :progreso="$progreso['diagnostico']" />

                <div id="zona-panel-matrices" class="lg:min-w-0">
                    @if(array_filter($veredictos))
                        <x-diagnostico-zona :zona="$zona" :veredictos="$veredictos" />
                    @endif

                    @foreach($estado->grupos() as $grupo)
                        <x-tarjeta :padding="false" class="mb-6 px-4 sm:px-6 pt-5 pb-2">
                            <h3 class="text-lg font-semibold text-gray-900 mb-3">{{ $grupo['titulo'] }}</h3>

                            @foreach($grupo['filas'] as $fila)
                                <x-fila-matriz :fila="$fila" :veredicto="$veredictos[$fila->clave] ?? null" />
                            @endforeach
                        </x-tarjeta>
                    @endforeach
                </div>

            </div>

    </div>
</x-app-layout>
