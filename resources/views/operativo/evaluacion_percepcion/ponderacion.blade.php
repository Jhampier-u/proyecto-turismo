<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="percepcion" actual="Resultados" />
        <x-cabecera-matriz clave="percepcion" :zona="$zona" apartado="Resultados" />
        <x-pestanas-matriz clave="percepcion" :zona="$zona" activa="resultados" />
    </x-slot>

    @php
        // No basta con que la evaluación exista: desde el guardado parcial
        // puede existir a medias, y entonces percepcion_total está en null.
        // Sin esta condición, $totalPct daría 0 y la matriz se leería como
        // «Percepción Desfavorable» sin que nadie haya respondido nada.
        $sinDatos      = ! $evaluacion || $evaluacion->percepcion_total === null;
        $etiquetaValor = fn($v) => match((int)$v) { 1 => 'Negativo', 2 => 'Neutral', 3 => 'Positivo', default => '—' };
        $colorValor    = fn($v) => match((int)$v) { 1 => 'bg-red-100 text-red-800', 2 => 'bg-yellow-100 text-yellow-800', 3 => 'bg-green-100 text-green-800', default => 'bg-gray-100 text-gray-600' };
        $totalPct      = $sinDatos ? 0 : $evaluacion->percepcion_total * 100;
        $interpTexto   = $sinDatos ? 'Percepción Desfavorable' : \App\Matrices\Percepcion::interpretacion($evaluacion->percepcion_total);
        $interp        = [$interpTexto, [
            'Percepción Favorable'    => 'bg-green-50 border-green-200 text-green-800',
            'Percepción Moderada'     => 'bg-yellow-50 border-yellow-200 text-yellow-800',
            'Percepción Desfavorable' => 'bg-red-50 border-red-200 text-red-800',
        ][$interpTexto]];
    @endphp

    @if($sinDatos)
        <x-matriz-sin-resultados
            nombre="Percepción de la localidad"
            :zona="$zona"
            ruta-formulario="operativo.evaluacion_percepcion.edit" />
    @else

    <div class="py-6 sm:py-8">
            <x-flash-exito />

            <x-tarjeta :padding="false" class="overflow-hidden p-4 sm:p-6">

                @if($evaluacion?->exists && $evaluacion->user)
                    <p class="text-sm text-gray-500 mb-4">
                        Última edición: {{ $evaluacion->user->name }},
                        {{ $evaluacion->updated_at->diffForHumans() }}
                    </p>
                @endif

                <h3 class="text-lg font-semibold text-gray-900 mb-6">
                    Evaluación de la Percepción Local hacia el Turismo
                </h3>

                {{-- Tabla detalle por atributo --}}
                <x-tabla-desplazable class="border border-gray-200 mb-8">
                    <table class="min-w-full text-sm border-collapse">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="border border-gray-200 p-3 font-medium">Categoría</th>
                                <th class="border border-gray-200 p-3 font-medium">Código</th>
                                <th class="border border-gray-200 p-3 font-medium text-left">Atributo</th>
                                <th class="border border-gray-200 p-3 font-medium">Valor</th>
                                <th class="border border-gray-200 p-3 font-medium">Categoría</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-800">
                            @foreach($categorias as $codigo => $cat)
                                @php $items = $cat['items']; $count = count($items); $i = 0; @endphp
                                @foreach($items as $campo => $etiqueta)
                                    <tr>
                                        @if($i === 0)
                                            <td rowspan="{{ $count }}" class="border border-gray-200 p-2 font-semibold bg-gray-50 align-middle text-center">
                                                {{ $cat['nombre'] }}<br>
                                                <span class="text-xs text-gray-500">({{ $codigo }})</span>
                                            </td>
                                        @endif
                                        <td class="border border-gray-200 p-2 text-center font-mono">{{ $codigo }}{{ $i + 1 }}</td>
                                        <td class="border border-gray-200 p-2">{{ $etiqueta }}</td>
                                        <td class="border border-gray-200 p-2 text-center font-semibold">{{ $evaluacion->$campo }}</td>
                                        <td class="border border-gray-200 p-2 text-center">
                                            <span class="inline-block px-2 py-1 rounded text-xs font-semibold {{ $colorValor($evaluacion->$campo) }}">
                                                {{ $etiquetaValor($evaluacion->$campo) }}
                                            </span>
                                        </td>
                                    </tr>
                                    @php $i++; @endphp
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </x-tabla-desplazable>

                {{-- Tabla ponderación --}}
                <h3 class="text-lg font-semibold text-gray-900 mt-8 mb-4">
                    Escala Valorativa y Ponderación por Categoría
                </h3>

                <x-tabla-desplazable class="border border-gray-200 mb-8">
                    <table class="min-w-full text-sm text-center border-collapse">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="border border-gray-200 p-3 font-medium">Categoría</th>
                                <th class="border border-gray-200 p-3 font-medium">Peso</th>
                                <th class="border border-gray-200 p-3 font-medium">Escala por Criterio (Promedio)</th>
                                <th class="border border-gray-200 p-3 font-medium">Valor Ponderado</th>
                                <th class="border border-gray-200 p-3 font-medium">% Cumplimiento</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($categorias as $codigo => $cat)
                                @php
                                    $mediaAttr = 'media_' . strtolower($codigo);
                                    $pondAttr  = 'pond_'  . strtolower($codigo);
                                    $media     = $evaluacion->$mediaAttr;
                                    $pond      = $evaluacion->$pondAttr;
                                    $cumpl     = ($media / 3) * 100;
                                @endphp
                                <tr>
                                    <td class="border border-gray-200 p-2 text-left font-semibold">{{ $cat['nombre'] }} ({{ $codigo }})</td>
                                    <td class="border border-gray-200 p-2">{{ number_format($cat['peso'] * 100, 0) }}%</td>
                                    <td class="border border-gray-200 p-2">{{ number_format($media, 2) }}</td>
                                    <td class="border border-gray-200 p-2 font-semibold">{{ number_format($pond, 3) }}</td>
                                    <td class="border border-gray-200 p-2">{{ number_format($cumpl, 1) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-indigo-50 text-indigo-900 font-semibold">
                            <tr>
                                <td colspan="3" class="border border-gray-200 p-3 text-right text-lg">PERCEPCIÓN TOTAL:</td>
                                <td class="border border-gray-200 p-3 text-xl">{{ number_format($evaluacion->percepcion_total, 3) }}</td>
                                <td class="border border-gray-200 p-3 text-xl">{{ number_format($totalPct, 1) }}%</td>
                            </tr>
                        </tfoot>
                    </table>
                </x-tabla-desplazable>

                {{-- Banner interpretación --}}
                <div class="{{ $interp[1] }} text-center border rounded-xl p-5 sm:p-8 mb-10">
                    <p class="text-sm font-medium text-gray-600">Interpretación global</p>
                    <p class="text-3xl font-semibold mt-1">{{ $interp[0] }}</p>
                    <p class="mt-2 text-sm text-gray-600">Nivel de percepción de la localidad hacia el turismo: <b>{{ number_format($totalPct, 1) }}%</b></p>
                </div>

                {{-- Gráfica de Radar --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-10">
                    <div>
                        <h4 class="text-base font-semibold text-gray-900 mb-3">Gráfica de Red (Radar)</h4>
                        <div style="position:relative;width:100%;height:360px;">
                            <canvas id="radarPercepcion"></canvas>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-base font-semibold text-gray-900 mb-3">Gráfica Lineal — Valor por Ítem</h4>
                        <div style="position:relative;width:100%;height:360px;">
                            <canvas id="lineaPercepcion"></canvas>
                        </div>
                    </div>
                </div>

                @if($evaluacion->acciones_mejora)
                    <div class="border-t pt-6 mb-6">
                        <h4 class="text-base font-semibold text-gray-900 mb-2">Acciones de Mejora Propuestas</h4>
                        <p class="bg-gray-50 p-4 rounded border text-gray-700 whitespace-pre-line">{{ $evaluacion->acciones_mejora }}</p>
                    </div>
                @endif

                <div class="mt-8 text-center space-x-3">
                    <x-boton :href="route('operativo.evaluacion_percepcion.edit', $zona->id)">
                        Ver el Formulario
                    </x-boton>
                </div>
            </x-tarjeta>
    </div>
    @endif

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
        const categoriasLabels = @json(array_values(array_map(fn($c) => $c['nombre'], $categorias)));
        {{-- @json() separa su argumento por comas (acepta flags y depth), así que
             un array literal se trunca: hay que pasarle siempre una variable. --}}
        @php $mediasPercepcion = [$evaluacion->media_ds, $evaluacion->media_pl, $evaluacion->media_pe, $evaluacion->media_no]; @endphp
        const mediasData = @json($mediasPercepcion);

        new Chart(document.getElementById('radarPercepcion').getContext('2d'), {
            type: 'radar',
            data: {
                labels: categoriasLabels,
                datasets: [{
                    label: 'Promedio (1–3)',
                    data: mediasData,
                    backgroundColor: 'rgba(99, 102, 241, 0.18)',
                    borderColor: 'rgba(99, 102, 241, 0.9)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(99, 102, 241, 1)',
                    pointRadius: 5
                }]
            },
            options: {
                maintainAspectRatio: false,
                scales: {
                    r: { min: 0, max: 3, ticks: { stepSize: 0.5 } }
                }
            }
        });

        @php
            $itemLabels = [];
            $itemValues = [];
            foreach ($categorias as $codigo => $cat) {
                foreach (array_keys($cat['items']) as $idx => $campo) {
                    $itemLabels[] = $codigo . ($idx + 1);
                    $itemValues[] = (int) $evaluacion->$campo;
                }
            }
        @endphp
        const itemLabels = @json($itemLabels);
        const itemValues = @json($itemValues);

        new Chart(document.getElementById('lineaPercepcion').getContext('2d'), {
            type: 'line',
            data: {
                labels: itemLabels,
                datasets: [{
                    label: 'Valor por Ítem',
                    data: itemValues,
                    borderColor: 'rgba(234, 88, 12, 0.9)',
                    backgroundColor: 'rgba(234, 88, 12, 0.15)',
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 4
                }]
            },
            options: {
                maintainAspectRatio: false,
                scales: {
                    y: { min: 0, max: 3, ticks: { stepSize: 1 } }
                }
            }
        });
        });
    </script>
</x-app-layout>
