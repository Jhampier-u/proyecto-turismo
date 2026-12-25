<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-2xl text-gray-800 leading-tight">
            Panel de administración
        </h2>
    </x-slot>

    @php
        $n = fn(int $cuantos, string $uno, string $varios) => $cuantos . ' ' . ($cuantos === 1 ? $uno : $varios);

        // Pasados estos, los avisos se pliegan: la tabla no puede quedar
        // enterrada bajo una lista de cuarenta.
        $aLaVista = array_slice($avisos, 0, 8);
        $plegados = array_slice($avisos, 8);
    @endphp

    <div class="py-10">

        <p data-cifras class="mb-8 flex flex-wrap gap-x-6 gap-y-2 text-base text-gray-700">
            <span>
                <a href="{{ route('admin.users.index') }}" class="font-semibold text-indigo-700 hover:underline">{{ $n($cifras['usuarios'], 'usuario', 'usuarios') }}</a>
                ({{ $n($cifras['jefes'], 'jefe de zona', 'jefes de zona') }} · {{ $cifras['equipo'] }} en equipos)
            </span>
            <a href="{{ route('admin.lugares.index') }}" class="font-semibold text-indigo-700 hover:underline">{{ $n($cifras['lugares'], 'lugar', 'lugares') }}</a>
            <a href="{{ route('admin.zonas.index') }}" class="font-semibold text-indigo-700 hover:underline">{{ $n($cifras['zonas'], 'zona', 'zonas') }}</a>
        </p>

        <section class="mb-10">
            <h3 class="text-lg font-semibold text-gray-900 mb-3">Necesita atención</h3>

            @if($avisos === [])
                <x-tarjeta>
                    <p class="text-base text-gray-700">Todo al día.</p>
                </x-tarjeta>
            @else
                <x-tarjeta :padding="false">
                    <ul class="divide-y divide-gray-200">
                        @foreach($aLaVista as $aviso)
                            @include('admin.partials.aviso', ['aviso' => $aviso])
                        @endforeach
                    </ul>

                    @if($plegados !== [])
                        <details class="border-t border-gray-200">
                            <summary class="cursor-pointer px-6 py-3 text-sm font-medium text-indigo-700">
                                Ver {{ $n(count($plegados), 'aviso más', 'avisos más') }}
                            </summary>
                            <ul class="divide-y divide-gray-200 border-t border-gray-200">
                                @foreach($plegados as $aviso)
                                    @include('admin.partials.aviso', ['aviso' => $aviso])
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </x-tarjeta>
            @endif
        </section>

        <section>
            <h3 class="text-lg font-semibold text-gray-900 mb-3">Avance de las zonas</h3>

            <x-tarjeta :padding="false" class="overflow-hidden">
                <x-tabla-desplazable>
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                @foreach(['Zona', 'Jefe', 'Validadas', 'Borradores', 'Última edición', 'Vocación turística', 'Producto'] as $columna)
                                    <th class="px-6 py-3 text-left text-sm font-medium text-gray-600 whitespace-nowrap">{{ $columna }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($zonas as $zona)
                                @php
                                    $p       = $progreso[$zona->id];
                                    $edicion = $ediciones[$zona->id];
                                    $vtt     = $veredictos[$zona->id]['vtt'];
                                @endphp
                                <tr data-zona="{{ $zona->id }}" class="hover:bg-gray-50">
                                    <td class="px-6 py-4 min-w-[12rem] [overflow-wrap:anywhere]">
                                        <a href="{{ route('operativo.zona.panel', $zona->id) }}"
                                           class="font-semibold text-indigo-700 hover:underline">{{ $zona->nombre }}</a>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $zona->jefe?->name ?? 'Sin asignar' }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-24 h-2 bg-gray-200 rounded-full overflow-hidden" aria-hidden="true">
                                                <div class="h-full bg-green-500 rounded-full"
                                                     style="width: {{ $p['total'] > 0 ? round($p['hechas'] / $p['total'] * 100) : 0 }}%"></div>
                                            </div>
                                            <span class="text-sm text-gray-700 whitespace-nowrap">{{ $p['hechas'] }} / {{ $p['total'] }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-700">{{ $p['borradores'] }}</td>
                                    <td class="px-6 py-4 min-w-[11rem] text-sm text-gray-700">
                                        @if($edicion === null)
                                            Sin empezar
                                        @else
                                            <span class="whitespace-nowrap" title="{{ $edicion['fecha']->format('d/m/Y H:i') }}">{{ $edicion['fecha']->diffForHumans() }}</span>
                                            @if($edicion['quien'] !== null)
                                                <span class="block text-gray-500">{{ $edicion['quien'] }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($vtt !== null)
                                            <x-veredicto :veredicto="$vtt" ajustable class="min-w-[9rem]" />
                                        @else
                                            <span class="text-gray-400" title="Hace falta validar FIT y FET">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-700 whitespace-nowrap">
                                        <a href="{{ route('operativo.producto.panel', $zona->id) }}" class="hover:underline">{{ $producto[$zona->id]['hechas'] }} / {{ $producto[$zona->id]['total'] }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-gray-600">
                                        @if($cifras['zonas'] === 0)
                                            Todavía no hay zonas.
                                            <a href="{{ route('admin.zonas.create') }}" class="font-medium text-indigo-700 hover:underline">Crear la primera</a>
                                        @else
                                            Esta página no tiene zonas.
                                            <a href="{{ route('admin.dashboard') }}" class="font-medium text-indigo-700 hover:underline">Volver a la primera</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-tabla-desplazable>
            </x-tarjeta>

            <div class="mt-4">{{ $zonas->links() }}</div>
        </section>
    </div>
</x-app-layout>
