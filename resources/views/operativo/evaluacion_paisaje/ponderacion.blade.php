<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="paisaje" actual="Resultados" />
        <x-cabecera-matriz clave="paisaje" :zona="$zona" apartado="Resultados" :evaluacion="$evaluacion" />
        <x-pestanas-matriz clave="paisaje" :zona="$zona" activa="resultados" />
    </x-slot>

    {{-- Dos casos, un mismo aviso: la matriz no existe (el admin puede abrir
         una zona sin empezar) o existe a medias, y entonces paisaje_total está
         en null. En ambos, seguir adelante rompería: $evaluacion->escenario
         necesita un total real. --}}
    @if(! $evaluacion || $evaluacion->paisaje_total === null)
        <x-matriz-sin-resultados
            nombre="Matriz de Paisaje"
            :zona="$zona"
            ruta-formulario="operativo.evaluacion_paisaje.edit" />
    @else

    @php
        $escenario = $evaluacion->escenario;

        // Clases completas: Tailwind purga las construidas por concatenación.
        $estilos = [
            'Eficiente'   => ['caja' => 'bg-green-50 border-green-200',   'texto' => 'text-green-700'],
            'Proactivo'   => ['caja' => 'bg-teal-50 border-teal-200',     'texto' => 'text-teal-700'],
            'Neutro'      => ['caja' => 'bg-yellow-50 border-yellow-200', 'texto' => 'text-yellow-700'],
            'Reactivo'    => ['caja' => 'bg-orange-50 border-orange-200', 'texto' => 'text-orange-700'],
            'Inexistente' => ['caja' => 'bg-red-50 border-red-200',       'texto' => 'text-red-700'],
        ][$escenario['nombre']];

        $etiquetas = collect($categorias)->map(fn($c) => $c['nombre'])->values()->all();
        $valores   = collect($categorias)->keys()
            ->map(fn($clave) => round($evaluacion->{"{$clave}_promedio"}, 3))->all();
    @endphp

    <div class="py-6">
            <x-flash-exito />
            <x-validacion :zona="$zona" clave="paisaje" />

            <div class="w-full p-5 rounded-xl border text-center mb-6 {{ $estilos['caja'] }}">
                <p class="text-sm text-gray-600">Escenario</p>
                <p class="text-3xl font-semibold {{ $estilos['texto'] }}">{{ $escenario['nombre'] }}</p>
                <p class="text-lg font-semibold text-gray-700 mt-2">
                    {{ number_format($evaluacion->paisaje_total, 2) }} / 5.00
                    <span class="text-sm font-normal text-gray-500">({{ $escenario['rango'] }})</span>
                </p>
                <p class="text-gray-600 mt-3 max-w-3xl mx-auto text-sm leading-relaxed">{{ $escenario['texto'] }}</p>
            </div>

            <div class="grid xl:grid-cols-[2fr_3fr] gap-6 mb-6">
            <x-tarjeta class="min-w-0">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Perfil por categoría</h3>
                <div class="relative h-[340px]">
                    <canvas id="radarPaisaje"></canvas>
                </div>
            </x-tarjeta>

            <x-tarjeta class="min-w-0">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Desglose</h3>
                <x-tabla-desplazable>
                    <table class="min-w-full text-sm border-collapse border border-gray-200">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="border border-gray-200 p-3 font-medium text-left">Categoría</th>
                                <th class="border border-gray-200 p-3 font-medium">Promedio</th>
                                <th class="border border-gray-200 p-3 font-medium">Lectura</th>
                                <th class="border border-gray-200 p-3 font-medium">Peso</th>
                                <th class="border border-gray-200 p-3 font-medium">Aporte</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-800">
                            @foreach($categorias as $clave => $categoria)
                                @php $promedio = $evaluacion->{"{$clave}_promedio"}; @endphp
                                <tr>
                                    <td class="border border-gray-200 p-2">
                                        {{ $categoria['nombre'] }}
                                        <span class="text-gray-400">({{ strtoupper($clave) }})</span>
                                    </td>
                                    <td class="border border-gray-200 p-2 text-center">{{ number_format($promedio, 2) }}</td>
                                    <td class="border border-gray-200 p-2 text-center">{{ $evaluacion->lecturaDe($clave) }}</td>
                                    <td class="border border-gray-200 p-2 text-center">{{ rtrim(rtrim(number_format($categoria['peso'] * 100, 1), '0'), '.') }}%</td>
                                    <td class="border border-gray-200 p-2 text-center">{{ number_format($promedio * $categoria['peso'], 3) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-indigo-50 text-indigo-900 font-semibold">
                            <tr>
                                <td colspan="4" class="border border-gray-200 p-3 text-right">RESULTADO</td>
                                <td class="border border-gray-200 p-3 text-center">{{ number_format($evaluacion->paisaje_total, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </x-tabla-desplazable>
            </x-tarjeta>

            </div>

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Detalle por criterio</h3>
                <div class="lg:columns-2 lg:gap-8">
                @foreach($categorias as $clave => $categoria)
                    <div class="break-inside-avoid pb-6">
                    <h4 class="text-base font-semibold text-gray-900 mb-2">{{ $categoria['nombre'] }}</h4>
                    <x-tabla-desplazable>
                        <table class="min-w-full text-sm border-collapse border border-gray-200">
                            <tbody>
                                @foreach($categoria['criterios'] as $campo => $criterio)
                                    <tr>
                                        <td class="border border-gray-200 p-2">{{ $criterio['nombre'] }}</td>
                                        <td class="border border-gray-200 p-2 text-center w-16">{{ $evaluacion->$campo }}</td>
                                        <td class="border border-gray-200 p-2 w-48">{{ $criterio['niveles'][$evaluacion->$campo] ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </x-tabla-desplazable>
                    </div>
                @endforeach
                </div>
            </x-tarjeta>

    </div>

    {{-- El gráfico va dentro del @else: sin evaluación no hay datos que pintar
         y sus variables no existen. --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <script>
        new Chart(document.getElementById('radarPaisaje').getContext('2d'), {
            type: 'radar',
            data: {
                labels: @json($etiquetas).map(t => t.replace(' Paisaj', '|Paisaj').replace(' de Interés', '|de Interés').split('|')),
                datasets: [{
                    label: @json($zona->nombre),
                    data: @json($valores),
                    backgroundColor: 'rgba(79, 70, 229, 0.15)',
                    borderColor: 'rgba(79, 70, 229, 0.9)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(79, 70, 229, 1)',
                    pointRadius: 5,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { r: { min: 0, max: 5, ticks: { stepSize: 1 } } },
                plugins: { legend: { display: false } },
            },
        });
    </script>

    @endif
</x-app-layout>
