<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-2xl text-gray-900 leading-tight">
                Mis Zonas Asignadas
            </h2>
            @if($zonas->count() > 1)
                <x-boton :href="route('operativo.comparar')" variante="secundario">Comparar zonas</x-boton>
            @endif
        </div>
    </x-slot>

    {{-- La preferencia vive en 'zonas_vista', clave propia y separada de la
         de Inventario ('inventario_vista'), para que cambiar una no afecte
         a la otra. --}}
    <div class="py-6" x-data="{ vista: localStorage.getItem('zonas_vista') || 'tarjetas' }"
         x-init="$watch('vista', v => localStorage.setItem('zonas_vista', v))">

            <x-flash-exito />

            @if($zonas->isEmpty())
            {{-- Y nada más: sin zonas no hay cifras que sumar, ni orden que
                 elegir, ni maquetación que conmutar. Un conmutador que no
                 conmuta nada es una pregunta sin respuesta posible. --}}
            <div class="bg-yellow-50 border border-yellow-200 p-4 rounded-xl">
                <p class="text-sm text-yellow-700">No tienes zonas asignadas actualmente. Contacta al administrador.</p>
            </div>
            @else

            @if(auth()->user()->esJefe())
                @if($solicitudes->isNotEmpty() || $plazos->isNotEmpty())
                    <div class="grid grid-cols-1 {{ $solicitudes->isNotEmpty() && $plazos->isNotEmpty() ? 'lg:grid-cols-2' : '' }} gap-6 mb-6 items-start">
                        @if($solicitudes->isNotEmpty())
                            <x-tarjeta :padding="false" class="px-4 sm:px-6 pt-5 pb-2">
                                <h3 class="text-lg font-semibold text-gray-900">Por validar</h3>
                                <x-lista-solicitudes :solicitudes="$solicitudes->take(4)" />
                                @if($solicitudes->count() > 4)
                                    <a href="{{ route('validaciones.index') }}" class="block border-t border-gray-200 py-3 text-sm text-indigo-700 hover:underline">Ver las {{ $solicitudes->count() }}</a>
                                @endif
                            </x-tarjeta>
                        @endif
                        @if($plazos->isNotEmpty())
                            <x-tarjeta :padding="false" class="px-4 sm:px-6 pt-5 pb-2">
                                <h3 class="text-lg font-semibold text-gray-900">Plazos próximos</h3>
                                <x-lista-tareas :tareas="$plazos->take(4)" con-persona />
                                @if($plazos->count() > 4)
                                    <details class="border-t border-gray-200">
                                        <summary class="cursor-pointer py-3 text-sm text-indigo-700">Ver {{ $plazos->count() - 4 }} más</summary>
                                        <x-lista-tareas :tareas="$plazos->slice(4)" con-persona />
                                    </details>
                                @endif
                            </x-tarjeta>
                        @endif
                    </div>
                @endif
            @elseif($tareas->isNotEmpty() || $devueltas->isNotEmpty() || $completadas->isNotEmpty())
                <div class="grid grid-cols-1 {{ $devueltas->isNotEmpty() ? 'lg:grid-cols-2' : '' }} gap-6 mb-6 items-start">
                    @if($devueltas->isNotEmpty())
                        <x-tarjeta :padding="false" class="px-4 sm:px-6 pt-5 pb-2">
                            <h3 class="text-lg font-semibold text-gray-900">Para corregir</h3>
                            <x-lista-solicitudes :solicitudes="$devueltas" />
                        </x-tarjeta>
                    @endif
                    @if($tareas->isNotEmpty() || $completadas->isNotEmpty())
                        <x-tarjeta :padding="false" class="px-4 sm:px-6 pt-5 pb-2">
                            <h3 class="text-lg font-semibold text-gray-900">Mis tareas</h3>
                            @if($tareas->isEmpty())
                                <p class="py-4 text-base text-gray-700">Terminaste todas tus tareas.</p>
                            @else
                                <x-lista-tareas :tareas="$tareas" />
                            @endif
                            @if($completadas->isNotEmpty())
                                <details class="border-t border-gray-200">
                                    <summary class="cursor-pointer py-3 text-sm text-indigo-700">Completadas ({{ $completadas->count() }})</summary>
                                    <x-lista-tareas :tareas="$completadas" />
                                </details>
                            @endif
                        </x-tarjeta>
                    @endif
                </div>
            @endif

            {{-- ═══ SIGUIENTE PASO ═══════════════════════════════════════════════
                 El dashboard como punto de partida, no como índice: arriba, lo
                 siguiente que toca hacer. Con cero actividad todavía, solo se
                 pinta "siguiente sin terminar" -no hay nada que "seguir"-; con
                 todo validado, no se pinta ninguna de las dos. Nunca un panel
                 vacío: si no hay nada que decir, no se dice nada. --}}
            @if($proximoPaso['ultima'] || $proximoPaso['siguiente'])
            <div class="grid grid-cols-1 {{ $proximoPaso['ultima'] && $proximoPaso['siguiente'] ? 'lg:grid-cols-2' : '' }} gap-6 mb-6">
                @if($proximoPaso['ultima'])
                <x-tarjeta :padding="false" class="px-4 sm:px-6 pt-5 pb-2">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">
                        {{ $proximoPaso['fusionado'] ? 'Sigue por aquí — es donde lo dejaste' : 'Sigue por aquí' }}
                    </h3>
                    <x-fila-matriz :fila="$proximoPaso['ultima']['fila']" :zona="$proximoPaso['ultima']['zona']" />
                </x-tarjeta>
                @endif

                @if($proximoPaso['siguiente'])
                <x-tarjeta :padding="false" class="px-4 sm:px-6 pt-5 pb-2">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">
                        {{ $proximoPaso['ultima'] ? 'Todavía sin empezar' : 'Empieza por aquí' }}
                    </h3>
                    <x-fila-matriz :fila="$proximoPaso['siguiente']['fila']" :zona="$proximoPaso['siguiente']['zona']" />
                </x-tarjeta>
                @endif
            </div>
            @endif

            {{-- ═══ CIFRAS DE CONJUNTO ═══════════════════════════════════════════
                 Debajo de lo accionable, no encima: el siguiente paso sigue
                 siendo lo primero que se lee. Y solo con dos o más zonas —con
                 una, la franja repetiría lo que su propia tarjeta ya dice—.

                 Misma rejilla que el panel de administración (grid
                 md:grid-cols-3 sobre <x-tarjeta>): las dos portadas del
                 sistema quedan con la misma forma sin inventar un primitivo
                 nuevo. --}}
            @if($resumen['zonas'] >= 2)
            <div id="zonas-kpis" class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-6">
                <x-tarjeta>
                    <p class="text-3xl font-semibold text-gray-900">{{ $resumen['zonas'] }}</p>
                    <h3 class="text-base font-medium text-gray-900 mt-1">Zonas asignadas</h3>
                </x-tarjeta>

                <x-tarjeta>
                    <p class="text-3xl font-semibold text-gray-900">{{ $resumen['validadas'] }}</p>
                    <h3 class="text-base font-medium text-gray-900 mt-1">Matrices validadas</h3>
                    <p class="text-sm text-gray-600 mt-1">de {{ $resumen['matrices'] }} de Diagnóstico</p>
                    @if($resumen['producto']['matrices'] > 0)
                        <p class="text-sm text-gray-600">Producto: {{ $resumen['producto']['validadas'] }} de {{ $resumen['producto']['matrices'] }}</p>
                    @endif
                </x-tarjeta>

                <x-tarjeta>
                    <p class="text-3xl font-semibold text-gray-900">{{ $resumen['terminadas'] }}</p>
                    <h3 class="text-base font-medium text-gray-900 mt-1">Zonas terminadas</h3>
                    <p class="text-sm text-gray-600 mt-1">de {{ $resumen['zonas'] }}, en Diagnóstico</p>
                    @if($resumen['producto']['matrices'] > 0)
                        <p class="text-sm text-gray-600">Producto: {{ $resumen['producto']['terminadas'] }} de {{ $resumen['zonas'] }}</p>
                    @endif
                </x-tarjeta>
            </div>
            @endif

            <div class="flex justify-end mb-4">
                <x-conmutador-vista modelo="vista" />
            </div>

            {{-- ═══ VISTA LISTA ══════════════════════════════════════════════════
                 Una tabla de verdad, porque es una tabla: cinco columnas de la
                 misma naturaleza para varias zonas. En un teléfono no caben, y
                 por eso el contenedor lleva scroll horizontal en vez de
                 esconderse: elegir maquetación es del usuario, su preferencia
                 se guarda, y la de tarjetas -que es la que viene por defecto-
                 sigue siendo la que mejor funciona ahí. --}}
            <x-tarjeta :padding="false" id="zonas-lista" x-show="vista === 'lista'"
                 class="overflow-hidden">
                <x-tabla-desplazable>
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <x-cabecera-ordenable columna="nombre" :orden="$orden" :dir="$dir">Zona</x-cabecera-ordenable>
                                <x-cabecera-ordenable columna="lugar" :orden="$orden" :dir="$dir">Lugar</x-cabecera-ordenable>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600">Estado</th>
                                <x-cabecera-ordenable columna="progreso" :orden="$orden" :dir="$dir">Progreso</x-cabecera-ordenable>
                                <th scope="col" class="px-6 py-3 text-right text-sm font-medium text-gray-600">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($zonas as $zona)
                                @php $p = $progreso[$zona->id]; @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <p class="text-base text-gray-900">{{ $zona->nombre }}</p>
                                        {{-- Misma descripción que la tarjeta, para que cambiar de
                                             formato no le esconda este dato al usuario. --}}
                                        <p class="text-sm text-gray-600 mt-1 line-clamp-1">
                                            {{ $zona->descripcion ?? 'Sin descripción disponible.' }}
                                        </p>
                                    </td>

                                    {{-- Sin el 📍 de la tarjeta: aquí el lugar es una
                                         columna con su cabecera, y el emoji repetiría
                                         en cada fila lo que el encabezado ya dice. --}}
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $zona->lugar->nombre }}</td>

                                    <td class="px-6 py-4">
                                        <x-desglose-estados :progreso="$p" />
                                        <x-avance-producto :zona="$zona" :progreso="$producto[$zona->id]" class="mt-2" />
                                    </td>

                                    <td class="px-6 py-4">
                                        <x-barra-avance :progreso="$p" class="w-32" />
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex justify-end gap-2">
                                            <x-boton :href="route('operativo.zona.panel', $zona->id)">
                                                Abrir zona
                                            </x-boton>
                                            <x-boton :href="route('operativo.inventarios.index', $zona->id)" variante="secundario">
                                                Inventario
                                            </x-boton>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-tabla-desplazable>
            </x-tarjeta>

            {{-- ═══ VISTA TARJETAS ═══════════════════════════════════════════════ --}}
            {{-- Con una sola zona, la tarjeta ocupa el ancho y se parte en dos. --}}
            @php $unaSola = $zonas->count() === 1; @endphp
            <div id="zonas-tarjetas" x-show="vista === 'tarjetas'"
                 class="grid grid-cols-1 gap-6 {{ $unaSola ? '' : 'md:grid-cols-2 xl:grid-cols-3' }}">
                @foreach($zonas as $zona)
                <x-tarjeta :padding="false" class="flex flex-col hover:shadow-md transition-shadow">

                    <x-cabecera-zona :zona="$zona" />

                    <div class="flex flex-1 flex-col gap-5 p-4 sm:p-6 {{ $unaSola ? 'lg:grid lg:grid-cols-2 lg:gap-x-10' : '' }}">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">{{ $zona->nombre }}</h3>
                            <p class="text-sm text-gray-600 mt-1">📍 {{ $zona->lugar->nombre }}</p>

                            <p class="text-sm text-gray-600 mt-3 line-clamp-2">
                                {{ $zona->descripcion ?? 'Sin descripción disponible.' }}
                            </p>
                        </div>

                        <x-avance-modulos :zona="$zona" :diagnostico="$progreso[$zona->id]" :producto="$producto[$zona->id]"
                                          class="{{ $unaSola ? 'lg:row-span-2' : '' }}" />

                        {{-- Dos botones, no siete. El resto vive dentro de la zona.
                             Inventario se queda por ser lo que más se usa a diario. --}}
                        <div class="flex gap-2 mt-auto">
                            <x-boton :href="route('operativo.zona.panel', $zona->id)" class="flex-1 text-center">
                                Abrir zona
                            </x-boton>
                            <x-boton :href="route('operativo.inventarios.index', $zona->id)" variante="secundario">
                                Inventario
                            </x-boton>
                        </div>
                    </div>
                </x-tarjeta>
                @endforeach
            </div>

            @if(($actividad ?? collect())->isNotEmpty())
                <x-tarjeta :padding="false" class="mt-6 px-4 sm:px-6 pt-5 pb-2">
                    <div class="flex items-baseline justify-between gap-4">
                        <h3 class="text-lg font-semibold text-gray-900">Actividad del equipo</h3>
                        <a href="{{ route('actividad.index') }}" class="text-sm text-indigo-700 hover:underline">Ver toda</a>
                    </div>
                    <x-lista-actividad :actividad="$actividad" />
                </x-tarjeta>
            @endif
            @endif

    </div>
</x-app-layout>
