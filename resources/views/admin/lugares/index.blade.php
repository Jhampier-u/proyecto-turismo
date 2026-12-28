<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('admin.dashboard')" a="Panel de administración" class="mb-3" />
        <div class="flex flex-wrap justify-between items-center gap-3">
            <h2 class="font-semibold text-2xl text-gray-900 leading-tight">
                Catálogo de Lugares Geográficos
            </h2>
            <x-boton :href="route('admin.lugares.create')">
                + Nuevo Lugar
            </x-boton>
        </div>
    </x-slot>

    <div class="py-6">
            <x-flash-exito />

            @if($cifras['total'] === 0)
                <x-tarjeta>
                    <p class="text-base text-gray-700">Todavía no hay lugares. Un lugar es el cantón, la parroquia o el sector donde están tus zonas.</p>
                    <x-boton :href="route('admin.lugares.create')" class="mt-4">Crear el primero</x-boton>
                </x-tarjeta>
            @else
            <x-cifras :cifras="[
                [$cifras['total'], 'lugar', 'lugares', route('admin.lugares.index')],
                [$cifras['sin_uso'], 'sin zonas', 'sin zonas', route('admin.lugares.index', ['uso' => 'sin'])],
            ]" />

            <x-tarjeta class="overflow-hidden">

                <x-filtros :accion="route('admin.lugares.index')" :buscar="$buscar" ejemplo="Buscar por nombre"
                           :activo="$buscar !== '' || $provincia !== '' || $sinUso" class="mb-6">
                    <x-filtro-lista nombre="provincia" etiqueta="Provincia" todos="Provincia: todas" :opciones="$provincias" :valor="$provincia" />
                    <x-filtro-lista nombre="uso" etiqueta="Uso" todos="Zonas: con y sin" :opciones="['sin' => 'Sin zonas']" :valor="$sinUso ? 'sin' : ''" />
                </x-filtros>

                @if($lugares->isEmpty())
                    <p class="text-base text-gray-600 py-8 text-center">
                        No hay lugares que coincidan con la búsqueda.
                    </p>
                @else
                <x-tabla-desplazable>
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Nombre del Lugar</th>
                                <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Provincia</th>
                                <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Descripción</th>
                                <th class="px-6 py-3 text-center text-sm font-medium text-gray-600">Zonas</th>
                                <th class="px-6 py-3 text-right text-sm font-medium text-gray-600">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($lugares as $lugar)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-base text-gray-900">{{ $lugar->nombre }}</td>
                                <td class="px-6 py-4 text-base text-gray-600">{{ $lugar->provincia->nombre }}</td>
                                <td class="px-6 py-4 text-base text-gray-600">{{ Str::limit($lugar->descripcion, 50) }}</td>

                                <td class="px-6 py-4 text-center">
                                    @if($lugar->zonas_count === 0)
                                        <span class="text-sm text-gray-400">Sin uso</span>
                                    @else
                                        <span class="whitespace-nowrap text-sm bg-gray-100 text-gray-700 px-2.5 py-0.5 rounded-full">
                                            {{ $lugar->zonas_count }} {{ $lugar->zonas_count === 1 ? 'zona' : 'zonas' }}
                                        </span>
                                    @endif
                                </td>

                                <td class="px-6 py-4 text-right text-sm">
                                    <div class="flex justify-end gap-2">
                                        <x-boton :href="route('admin.lugares.edit', $lugar)" variante="secundario" tamano="compacto">Editar</x-boton>
                                        {{-- Borrar un lugar en uso lo rechaza el controlador, pero el
                                             aviso lo dice antes en vez de después. --}}
                                        <form action="{{ route('admin.lugares.destroy', $lugar) }}" method="POST"
                                              data-confirmar="{{ $lugar->zonas_count > 0 ? 'Este lugar está en uso (' . $lugar->zonas_count . ' ' . ($lugar->zonas_count === 1 ? 'zona' : 'zonas') . '). No se puede borrar mientras siga asignado.' : 'Esta acción no se puede deshacer.' }}"
                                              data-confirmar-titulo="¿Eliminar el lugar «{{ $lugar->nombre }}»?"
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
                @endif

                <div class="mt-4">{{ $lugares->links() }}</div>
            </x-tarjeta>
            @endif
    </div>
</x-app-layout>