<x-app-layout>
    <x-slot name="header">
        <x-migas actual="Comparar zonas" />
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Comparar zonas</h2>
            @if($elegidas->count() > 1)
                <x-boton :href="route('operativo.comparar.excel', ['zonas' => $elegidas->modelKeys()])" variante="secundario">Descargar Excel</x-boton>
            @endif
        </div>
    </x-slot>

    <div class="py-6 space-y-6">
        @if($todas->count() < 2)
            <x-tarjeta><p class="text-base text-gray-700">Hacen falta al menos dos zonas para comparar.</p></x-tarjeta>
        @else
            <x-tarjeta :padding="false">
                <details @if($elegidas->count() < 2) open @endif>
                    <summary class="cursor-pointer px-4 sm:px-6 py-4 text-base text-gray-900">
                        {{ $elegidas->count() < 2 ? 'Elige al menos dos zonas' : 'Cambiar zonas (' . $elegidas->count() . ' de ' . $todas->count() . ')' }}
                    </summary>
                    <form method="GET" action="{{ route('operativo.comparar') }}" class="border-t border-gray-200 px-4 sm:px-6 py-5"
                          x-data="{ marcadas: @js($elegidas->map(fn($z) => (string) $z->id)->values()) }">
                        <fieldset>
                            <legend class="text-sm text-gray-600">Entre 2 y {{ \App\Servicios\Comparacion::MAXIMO }} zonas</legend>
                            <div class="mt-3 grid gap-x-6 sm:grid-cols-2 xl:grid-cols-3 max-h-80 overflow-y-auto">
                                @foreach($todas as $zona)
                                    <label class="flex items-start gap-3 py-2.5">
                                        <input type="checkbox" name="zonas[]" value="{{ $zona->id }}" x-model="marcadas" @checked($elegidas->contains($zona))
                                               :disabled="marcadas.length >= {{ \App\Servicios\Comparacion::MAXIMO }} && ! marcadas.includes('{{ $zona->id }}')"
                                               class="mt-0.5 h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 disabled:opacity-40">
                                        <span class="min-w-0">
                                            <span class="block text-base text-gray-900 [overflow-wrap:anywhere]">{{ $zona->nombre }}</span>
                                            <span class="block text-sm text-gray-600">{{ $zona->lugar?->nombre }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <div class="mt-4 flex justify-end"><x-boton x-bind:disabled="marcadas.length < 2">Comparar</x-boton></div>
                    </form>
                </details>
            </x-tarjeta>

            @if($elegidas->count() > 1)
                @if($graficos)
                    <div class="grid gap-6 md:grid-cols-2 {{ count($graficos) === 4 ? '2xl:grid-cols-4' : (count($graficos) === 3 ? 'xl:grid-cols-3' : '') }}">
                        @foreach($graficos as $grafico)
                            <x-tarjeta>
                                <h3 class="text-lg font-semibold text-gray-900">{{ $grafico['titulo'] }}</h3>
                                <p class="mt-1 mb-4 text-sm text-gray-600">{{ $grafico['nota'] }}</p>
                                <x-barras-resultado :barras="$grafico['barras']" />
                            </x-tarjeta>
                        @endforeach
                    </div>
                @endif

                <x-tarjeta :padding="false" class="overflow-hidden">
                    <x-tabla-desplazable>
                        <table class="min-w-full">
                            <thead class="bg-gray-50">
                                <tr class="align-top">
                                    <th scope="col" class="sticky left-0 z-10 bg-gray-50 px-4 sm:px-6 py-3 text-left text-sm font-medium text-gray-600 min-w-36 sm:min-w-52">Matriz</th>
                                    @foreach($elegidas as $zona)
                                        <th scope="col" class="px-4 py-3 text-left font-normal min-w-44">
                                            <a href="{{ route('operativo.zona.panel', $zona->id) }}" class="text-base text-indigo-700 hover:underline [overflow-wrap:anywhere]">{{ $zona->nombre }}</a>
                                            <span class="mt-1 block text-sm text-gray-600">Diagnóstico {{ $progreso[$zona->id]['hechas'] }} de {{ $progreso[$zona->id]['total'] }}</span>
                                            @if($producto[$zona->id]['total'] > 0)<span class="block text-sm text-gray-600">Producto {{ $producto[$zona->id]['hechas'] }} de {{ $producto[$zona->id]['total'] }}</span>@endif
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            @foreach($grupos as $modulo => $grupo)
                                <tbody class="divide-y divide-gray-200 border-t border-gray-200">
                                    <tr>
                                        <th scope="rowgroup" class="sticky left-0 bg-white px-4 sm:px-6 pt-5 pb-3 text-left text-base font-semibold text-gray-900">{{ $modulo }}</th>
                                        <td colspan="{{ $elegidas->count() }}"></td>
                                    </tr>
                                    @foreach($grupo['filas'] as $fila)
                                        <tr class="align-top">
                                            <th scope="row" class="sticky left-0 bg-white px-4 sm:px-6 py-3 text-left text-sm font-normal text-gray-900">{{ $fila['nombre'] }}</th>
                                            @foreach($elegidas as $zona)
                                                <td class="px-4 py-3">
                                                    @if($v = $fila['veredictos'][$zona->id])
                                                        <x-veredicto :veredicto="$v" ajustable />
                                                    @else
                                                        <span class="text-sm text-gray-500">Sin validar</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            @endforeach
                        </table>
                    </x-tabla-desplazable>
                    @foreach($grupos as $modulo => $grupo)
                        @if($grupo['sin'])
                            <p class="border-t border-gray-200 px-4 sm:px-6 py-4 text-sm text-gray-600">
                                {{ $modulo }}, sin validar en ninguna: {{ implode(', ', $grupo['sin']) }}.
                            </p>
                        @endif
                    @endforeach
                </x-tarjeta>
            @endif
        @endif
    </div>
</x-app-layout>
