<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('admin.dashboard')" a="Panel de administración" class="mb-3" />
        <div class="flex flex-wrap justify-between items-center gap-3">
            <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Gestión de Zonas Turísticas</h2>
            <div class="flex flex-wrap gap-3">
                @if($cifras['total'] > 1)
                    <x-boton :href="route('operativo.comparar')" variante="secundario">Comparar zonas</x-boton>
                @endif
                <x-boton :href="route('admin.zonas.create')">+ Nueva Zona</x-boton>
            </div>
        </div>
    </x-slot>

    @php
        // Borrar una zona arrastra en cascada sus matrices, su inventario y
        // las fotos: la confirmación lo dice con los números de esa zona.
        $avisoBorrar = function ($zona) use ($progreso, $producto) {
            $p = $progreso[$zona->id];
            $q = $producto[$zona->id];
            $n = $zona->inventarios_count;

            $inventario = match (true) {
                $n === 0 => '',
                $n === 1 => ' y el único recurso de su inventario, con sus fotos',
                default  => " y los {$n} recursos de su inventario, con sus fotos",
            };

            return "Se borrarán también sus matrices "
                . "({$p['hechas']} de {$p['total']} validadas"
                . ($q['hechas'] + $q['borradores'] > 0 ? ", y {$q['hechas']} de {$q['total']} de Producto" : '')
                . "){$inventario}. "
                . 'Esta acción no se puede deshacer.';
        };
    @endphp

    {{-- Clave propia 'zonas_vista': la misma que usa «Mis Zonas», así que el
         admin y el jefe recuerdan cada uno su formato preferido sin pisarse
         (el admin no ve /mis-zonas y el jefe no ve /admin/zonas, pero
         comparten localStorage si son la misma persona en dos pestañas). --}}
    <div class="py-6" x-data="{ vista: localStorage.getItem('zonas_vista') || 'lista' }"
         x-init="$watch('vista', v => localStorage.setItem('zonas_vista', v))">

            <x-flash-exito />

            @if($cifras['total'] === 0)
                <x-tarjeta>
                    @if($hayLugares)
                        <p class="text-base text-gray-700">Todavía no hay zonas. En cada zona se rellenan las matrices de Diagnóstico y Producto.</p>
                        <x-boton :href="route('admin.zonas.create')" class="mt-4">Crear la primera</x-boton>
                    @else
                        <p class="text-base text-gray-700">Toda zona pertenece a un lugar: el cantón, la parroquia o el sector. Empieza por crear uno.</p>
                        <x-boton :href="route('admin.lugares.create')" class="mt-4">Crear un lugar</x-boton>
                    @endif
                </x-tarjeta>
            @else
            <x-cifras :cifras="[
                [$cifras['total'], 'zona', 'zonas', route('admin.zonas.index')],
                [$cifras['sin_empezar'], 'sin empezar', 'sin empezar', route('admin.zonas.index', ['avance' => 'sin_empezar'])],
                [$cifras['en_curso'], 'en curso', 'en curso', route('admin.zonas.index', ['avance' => 'en_curso'])],
                [$cifras['terminada'], 'terminada', 'terminadas', route('admin.zonas.index', ['avance' => 'terminada'])],
                [$cifras['sin_jefe'], 'sin jefe', 'sin jefe', route('admin.zonas.index', ['jefe' => 'sin'])],
            ]" />

            <x-filtros :accion="route('admin.zonas.index')" :buscar="$buscar" ejemplo="Buscar por nombre"
                       :activo="$buscar !== '' || $lugar !== '' || $jefe !== '' || $avance !== ''" class="mb-6">
                <x-filtro-lista nombre="lugar" etiqueta="Lugar" todos="Lugar: todos" :opciones="$lugares" :valor="$lugar" />
                <x-filtro-lista nombre="jefe" etiqueta="Jefe" todos="Jefe: todos" :opciones="collect(['sin' => 'Sin jefe'])->union($jefes)" :valor="$jefe" />
                <x-filtro-lista nombre="avance" etiqueta="Avance" todos="Avance: todos" :opciones="$avances" :valor="$avance" />
            </x-filtros>

            @if($zonas->isEmpty())
                <x-tarjeta><p class="py-4 text-center text-base text-gray-600">No hay zonas que coincidan con la búsqueda.</p></x-tarjeta>
            @else
            <div class="flex justify-end mb-4">
                <x-conmutador-vista modelo="vista" />
            </div>

            {{-- ═══ VISTA LISTA ══════════════════════════════════════════════════ --}}
            <x-tarjeta :padding="false" x-show="vista === 'lista'" class="overflow-hidden">
                <x-tabla-desplazable>
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Zona</th>
                                <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Ubicación</th>
                                <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Jefe</th>
                                <th class="px-6 py-3 text-center text-sm font-medium text-gray-600">Equipo</th>
                                <th class="px-6 py-3 text-center text-sm font-medium text-gray-600">Progreso</th>
                                <th class="px-6 py-3 text-right text-sm font-medium text-gray-600">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($zonas as $zona)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        @if($zona->imagen_path)
                                            <x-foto :ruta="$zona->imagen_path" alt=""
                                                    class="w-10 h-10 flex-shrink-0 rounded-full object-cover border shadow-sm" />
                                        @else
                                            <div class="w-10 h-10 flex-shrink-0 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-700 text-sm">
                                                {{ $zona->iniciales() }}
                                            </div>
                                        @endif
                                        <div class="text-base text-gray-900">{{ $zona->nombre }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $zona->lugar->nombre ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $zona->jefe->name ?? 'Sin Asignar' }}</td>
                                <td class="px-6 py-4 text-center">
                                    <span class="whitespace-nowrap bg-gray-100 text-gray-700 text-sm px-2.5 py-0.5 rounded-full">
                                        {{ $zona->equipo_count }} {{ $zona->equipo_count === 1 ? 'miembro' : 'miembros' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center text-sm text-gray-600">
                                    @php $p = $progreso[$zona->id]; @endphp
                                    {{ $p['hechas'] }} / {{ $p['total'] }}
                                    <x-avance-producto :zona="$zona" :progreso="$producto[$zona->id]" class="mt-1 whitespace-nowrap" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end items-center gap-2">
                                        <x-boton :href="route('operativo.zona.panel', $zona->id)" variante="primario" tamano="compacto">Abrir zona</x-boton>
                                        <x-boton :href="route('admin.zonas.edit', $zona->id)" variante="secundario" tamano="compacto">Editar</x-boton>
                                        <form action="{{ route('admin.zonas.destroy', $zona->id) }}" method="POST"
                                              data-confirmar="{{ $avisoBorrar($zona) }}"
                                              data-confirmar-titulo="¿Eliminar la zona «{{ $zona->nombre }}»?"
                                              data-confirmar-boton="Eliminar"
                                              data-confirmar-peligro>
                                            @csrf @method('DELETE')
                                            <x-boton variante="secundario" tamano="compacto" class="text-red-700">Eliminar</x-boton>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-tabla-desplazable>
            </x-tarjeta>

            {{-- ═══ VISTA TARJETAS ═══════════════════════════════════════════════ --}}
            <div x-show="vista === 'tarjetas'"
                 class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($zonas as $zona)
                <x-tarjeta :padding="false" class="hover:shadow-md transition duration-300">

                    <x-cabecera-zona :zona="$zona" />

                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900">{{ $zona->nombre }}</h3>
                        <p class="text-sm text-gray-600 mt-1">📍 {{ $zona->lugar->nombre ?? 'N/A' }}</p>
                        <p class="text-sm text-gray-900 mt-1">{{ $zona->jefe->name ?? 'Sin Asignar' }}</p>

                        <span class="inline-block mt-2 bg-gray-100 text-gray-700 text-sm px-2.5 py-0.5 rounded-full">
                            {{ $zona->equipo_count }} {{ $zona->equipo_count === 1 ? 'miembro' : 'miembros' }}
                        </span>

                        <x-avance-modulos :zona="$zona" :diagnostico="$progreso[$zona->id]" :producto="$producto[$zona->id]" class="mt-5" />

                        <div class="flex gap-2 mt-5">
                            <x-boton :href="route('operativo.zona.panel', $zona->id)" variante="primario" tamano="compacto" class="flex-1">Abrir zona</x-boton>
                            <x-boton :href="route('admin.zonas.edit', $zona->id)" variante="secundario" tamano="compacto">Editar</x-boton>
                            <form action="{{ route('admin.zonas.destroy', $zona->id) }}" method="POST"
                                  data-confirmar="{{ $avisoBorrar($zona) }}"
                                  data-confirmar-titulo="¿Eliminar la zona «{{ $zona->nombre }}»?"
                                  data-confirmar-boton="Eliminar"
                                  data-confirmar-peligro>
                                @csrf @method('DELETE')
                                <x-boton variante="secundario" tamano="compacto" class="text-red-700">Eliminar</x-boton>
                            </form>
                        </div>
                    </div>
                </x-tarjeta>
                @endforeach
            </div>

            {{-- El paginador queda fuera de los dos x-show: el conmutador cambia
                 la maquetación, no la consulta. La página sigue trayendo diez
                 zonas y el paginador sigue ahí, se mire como se mire. --}}
            <div class="mt-4">{{ $zonas->links() }}</div>
            @endif
            @endif
    </div>
</x-app-layout>
