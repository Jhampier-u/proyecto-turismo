<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="valoracion_territorial" actual="Resultados" />
        <x-cabecera-matriz clave="valoracion_territorial" :zona="$zona" apartado="Resultados" />
        <x-pestanas-matriz clave="valoracion_territorial" :zona="$zona" activa="resultados" />
    </x-slot>

    @php
        // No basta con que la evaluación exista: desde el guardado parcial
        // puede existir a medias, y entonces sus totales están en null. Pintar
        // ese null da un 0,00 que parece un territorio valorado con ceros.
        $sinDatos = ! $evaluacion || $evaluacion->ct_total === null;
    @endphp

    @if($sinDatos)
        <x-matriz-sin-resultados
            nombre="Valoración territorial"
            :zona="$zona"
            ruta-formulario="operativo.evaluacion_valoracion_territorial.edit" />
    @else

    <div class="py-6 sm:py-8">
            <x-flash-exito />

            <x-tarjeta :padding="false" class="overflow-hidden p-4 sm:p-6">

                <h3 class="text-lg font-semibold text-gray-900 mb-8">
                    Matriz de Valoración Territorial
                </h3>

                @if($evaluacion?->exists && $evaluacion->user)
                    <p class="text-sm text-gray-500 mb-4">
                        Última edición: {{ $evaluacion->user->name }},
                        {{ $evaluacion->updated_at->diffForHumans() }}
                    </p>
                @endif

                {{-- ══════════════════════════════════════════
                     RESULTADO FINAL - CUADRANTE
                ══════════════════════════════════════════ --}}
                @php
                    $estilos = [
                        'Territorio a Priorizar para el Turismo IV' => ['caja' => 'bg-green-50 border-green-500',  'texto' => 'text-green-700',  'emoji' => '🟢', 'lectura' => 'Apto en ambas dimensiones: contenido territorial y conectividad.'],
                        'Territorio con Limitación II'              => ['caja' => 'bg-yellow-50 border-yellow-500','texto' => 'text-yellow-700', 'emoji' => '🟡', 'lectura' => 'Bien conectado, pero sin base territorial suficiente.'],
                        'Territorio con Limitación III'             => ['caja' => 'bg-indigo-50 border-indigo-500',    'texto' => 'text-indigo-700',   'emoji' => '🔵', 'lectura' => 'Con base territorial, pero aislado.'],
                        'Territorio No Apto para el Turismo'        => ['caja' => 'bg-red-50 border-red-500',      'texto' => 'text-red-700',    'emoji' => '🔴', 'lectura' => 'Ni contenido territorial ni conectividad.'],
                    ][$evaluacion->cuadrante];
                @endphp

                <div class="w-full mx-auto p-8 rounded-xl border-4 text-center mb-10 {{ $estilos['caja'] }}">
                    <p class="text-5xl mb-3">{{ $estilos['emoji'] }}</p>
                    <p class="text-2xl font-semibold uppercase {{ $estilos['texto'] }}">{{ $evaluacion->cuadrante }}</p>
                    <p class="text-gray-600 mt-2 text-sm max-w-xl mx-auto">{{ $estilos['lectura'] }}</p>
                    <div class="grid grid-cols-2 gap-6 mt-6 max-w-sm mx-auto">
                        <x-tarjeta :padding="false" class="p-4">
                            <p class="text-xs text-gray-500 uppercase font-bold">Contenido Territorial (CT) <x-ayuda termino="CT" /></p>
                            <p class="text-4xl font-semibold text-indigo-600">{{ number_format($evaluacion->ct_total, 2) }}</p>
                            <p class="text-xs text-gray-400">Escala 0 – 2</p>
                        </x-tarjeta>
                        <x-tarjeta :padding="false" class="p-4">
                            <p class="text-xs text-gray-500 uppercase font-bold">Ubicación y Conectividad (UC) <x-ayuda termino="UC" /></p>
                            <p class="text-4xl font-semibold text-teal-600">{{ number_format($evaluacion->uc_total, 2) }}</p>
                            <p class="text-xs text-gray-400">Escala 0 – 2</p>
                        </x-tarjeta>
                    </div>
                </div>

                {{-- ══════════════════════════════════════════
                     GRÁFICO DE CUADRANTES
                ══════════════════════════════════════════ --}}
                <h4 class="text-lg font-semibold text-gray-900 mb-4">Posición en el Plano de Valoración Territorial</h4>

                <div class="max-w-2xl mx-auto mb-10">
                    <div class="grid grid-cols-2 gap-2 text-xs text-center mb-2">
                        <div class="bg-yellow-50 border border-yellow-300 rounded p-2">
                            <strong>Territorio con Limitación II</strong><br>
                            <span class="text-gray-500">UC ≥ 1 · CT &lt; 1</span>
                        </div>
                        <div class="bg-green-50 border border-green-300 rounded p-2">
                            <strong>Territorio a Priorizar para el Turismo IV</strong><br>
                            <span class="text-gray-500">CT ≥ 1 · UC ≥ 1</span>
                        </div>
                    </div>

                    <canvas id="cuadranteVT" height="420"></canvas>

                    <div class="grid grid-cols-2 gap-2 text-xs text-center mt-2">
                        <div class="bg-red-50 border border-red-300 rounded p-2">
                            <strong>Territorio No Apto para el Turismo</strong><br>
                            <span class="text-gray-500">UC &lt; 1 · CT &lt; 1</span>
                        </div>
                        <div class="bg-indigo-50 border border-indigo-300 rounded p-2">
                            <strong>Territorio con Limitación III</strong><br>
                            <span class="text-gray-500">UC &lt; 1 · CT ≥ 1</span>
                        </div>
                    </div>
                </div>

                {{-- ══════════════════════════════════════════
                     TABLAS DE DESGLOSE POR DIMENSIÓN
                ══════════════════════════════════════════ --}}
                @foreach([['Contenido Territorial (CT)', $ct, $evaluacion->ct_total], ['Ubicación y Conectividad (UC)', $uc, $evaluacion->uc_total]] as [$titulo, $grupo, $total])
                    <h4 class="text-base font-semibold text-gray-900 mt-6 mb-2">{{ $titulo }}</h4>
                    <x-tabla-desplazable class="mb-4">
                        <table class="min-w-full text-sm border-collapse border border-gray-200">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="border border-gray-200 p-2 font-medium text-left">Criterio</th>
                                    <th class="border border-gray-200 p-2 font-medium">Calificación</th>
                                    <th class="border border-gray-200 p-2 font-medium">Peso</th>
                                    <th class="border border-gray-200 p-2 font-medium">Aporte</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($grupo as $campo => $criterio)
                                    <tr>
                                        <td class="border border-gray-200 p-2">{{ $criterio['nombre'] }}</td>
                                        <td class="border border-gray-200 p-2 text-center font-semibold">{{ $evaluacion->$campo }}</td>
                                        <td class="border border-gray-200 p-2 text-center">{{ $criterio['peso'] * 100 }}%</td>
                                        <td class="border border-gray-200 p-2 text-center">{{ number_format($evaluacion->$campo * $criterio['peso'], 3) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-indigo-50 text-indigo-900 font-semibold">
                                <tr>
                                    <td colspan="3" class="border border-gray-200 p-2 text-right">TOTAL</td>
                                    <td class="border border-gray-200 p-2 text-center">{{ number_format($total, 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </x-tabla-desplazable>
                @endforeach

                {{-- Botones --}}
                <div class="mt-8 flex gap-4 justify-center flex-wrap">
                    <x-boton :href="route('operativo.evaluacion_valoracion_territorial.edit', $zona->id)">
                        ← Volver al Formulario
                    </x-boton>
                </div>

            </x-tarjeta>
    </div>
    @endif

    {{-- Gráfico de dispersión con Chart.js --}}
    @unless($sinDatos)
    @php
        $punto = [['x' => (float) $evaluacion->ct_total, 'y' => (float) $evaluacion->uc_total]];
    @endphp
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <script>
        new Chart(document.getElementById('cuadranteVT').getContext('2d'), {
            type: 'scatter',
            data: {
                datasets: [{
                    label: @json($zona->nombre),
                    data: @json($punto),
                    backgroundColor: 'rgba(79, 70, 229, 0.9)',
                    pointRadius: 12,
                    pointHoverRadius: 16,
                }],
            },
            options: {
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => `CT: ${ctx.parsed.x.toFixed(2)} | UC: ${ctx.parsed.y.toFixed(2)}`
                        }
                    },
                },
                scales: {
                    x: {
                        min: 0,
                        max: 2,
                        title: { display: true, text: 'Contenido Territorial (CT)' },
                        ticks: { stepSize: 0.5 },
                        grid: { color: ctx => ctx.tick.value === 1 ? 'rgba(0,0,0,0.4)' : 'rgba(0,0,0,0.1)' },
                    },
                    y: {
                        min: 0,
                        max: 2,
                        title: { display: true, text: 'Ubicación y Conectividad (UC)' },
                        ticks: { stepSize: 0.5 },
                        grid: { color: ctx => ctx.tick.value === 1 ? 'rgba(0,0,0,0.4)' : 'rgba(0,0,0,0.1)' },
                    },
                },
            },
        });
    </script>
    @endunless
</x-app-layout>
