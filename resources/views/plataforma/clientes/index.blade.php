<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-4">
            <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Clientes</h2>
            <x-boton :href="route('plataforma.clientes.create')">+ Nuevo cliente</x-boton>
        </div>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />

        <x-tarjeta>
            @if($clientes->isEmpty() && $buscar === '')
                <div class="py-10 text-center">
                    <p class="text-base text-gray-900">Todavía no hay clientes.</p>
                    <p class="mt-1 text-sm text-gray-600">Crea el primero y añade a la persona que lo va a administrar.</p>
                    <x-boton :href="route('plataforma.clientes.create')" class="mt-5">Crear el primer cliente</x-boton>
                </div>
            @else
                <form method="GET" class="flex flex-wrap gap-3 mb-6">
                    <input type="search" name="buscar" value="{{ $buscar }}" placeholder="Buscar por nombre" aria-label="Buscar por nombre"
                           class="flex-1 min-w-48 text-base border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <x-boton>Buscar</x-boton>
                    @if($buscar !== '')
                        <x-boton :href="route('plataforma.clientes.index')" variante="secundario">Limpiar</x-boton>
                    @endif
                </form>

                @if($clientes->isEmpty())
                    <p class="py-8 text-center text-base text-gray-600">Ningún cliente coincide con la búsqueda.</p>
                @else
                    <x-tabla-desplazable>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    @foreach(['Cliente', 'Zonas', 'Personas', 'Matrices validadas', 'Licencia', 'Estado'] as $columna)
                                        <th class="px-6 py-3 text-left text-sm font-medium text-gray-600 whitespace-nowrap">{{ $columna }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($clientes as $cliente)
                                    @php $suyo = $avance[$cliente->id] ?? ['hechas' => 0, 'total' => 0]; @endphp
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 min-w-[12rem]">
                                            <a href="{{ route('plataforma.clientes.show', $cliente) }}" class="text-base text-indigo-700 hover:underline">{{ $cliente->nombre }}</a>
                                            <span class="block text-sm text-gray-500">{{ $cliente->etiquetaTipo() }}</span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">{{ $cliente->zonas_count }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-700">{{ $cliente->usuarios_count }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-700 whitespace-nowrap">{{ $suyo['total'] === 0 ? '—' : "{$suyo['hechas']} / {$suyo['total']}" }}</td>
                                        <td class="px-6 py-4 text-sm whitespace-nowrap {{ $cliente->licencia?->vencida() ? 'text-red-700' : 'text-gray-700' }}">
                                            {{ match (true) {
                                                $cliente->licencia === null    => 'Sin licencia',
                                                $cliente->licencia->vencida() => 'Venció el ' . $cliente->licencia->fin->format('d/m/Y'),
                                                default                       => 'Hasta el ' . $cliente->licencia->fin->format('d/m/Y'),
                                            } }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if(! $cliente->activa)
                                                <span class="rounded-full px-2.5 py-0.5 text-sm bg-red-100 text-red-800">Suspendido</span>
                                            @elseif($cliente->administradores_count === 0)
                                                <span class="rounded-full px-2.5 py-0.5 text-sm bg-amber-100 text-amber-800">Sin administrador</span>
                                            @else
                                                <span class="rounded-full px-2.5 py-0.5 text-sm bg-green-100 text-green-800">Activo</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </x-tabla-desplazable>
                    <div class="mt-4">{{ $clientes->links() }}</div>
                @endif
            @endif
        </x-tarjeta>
    </div>
</x-app-layout>
