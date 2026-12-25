<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="vtt" />
        <x-cabecera-matriz clave="vtt" :zona="$zona" />
    </x-slot>

    <div class="py-6 sm:py-8">
            {{-- Sin `actual`: la Vocación del territorio ES esta página, no un
                 apartado suyo. Y sin enlace, porque es una matriz derivada de
                 FIT y FET que no tiene formulario al que llevar. --}}

            <x-tarjeta :padding="false" class="overflow-hidden p-4 sm:p-6">

                <h3 class="text-lg font-semibold text-gray-900 mb-8">Dictamen Final</h3>

                <div class="flex flex-col items-center mb-10">
                    <p class="text-base font-bold text-gray-500 uppercase tracking-widest mb-6">
                        Gráfica de Vocación Turística del Territorio
                    </p>

                    @php
                        $vttVal  = (float) $vtt->vtt;
                        $cx = 280; $cy = 260;
                        $Ro = 220; $Ri = 130;

                        // valor 0→180°(izq), 3→0°(der)
                        $deg     = 180 - ($vttVal / 3) * 180;
                        $rad     = deg2rad($deg);

                        // Punta aguja
                        $tipX = $cx + ($Ro - 18) * cos($rad);
                        $tipY = $cy - ($Ro - 18) * sin($rad);

                        // Base aguja (perpendicular, ancho ±7px)
                        $pw   = 7;
                        $perp = $rad + M_PI / 2;
                        $lx   = $cx + $pw * cos($perp); $ly = $cy - $pw * sin($perp);
                        $rx   = $cx - $pw * cos($perp); $ry = $cy + $pw * sin($perp);

                        // Cola
                        $tailX = $cx - 22 * cos($rad);
                        $tailY = $cy + 22 * sin($rad);
                    @endphp

                    @php
                        $media = \App\Models\VocacionTuristicaTerritorio::UMBRAL_MEDIA;
                        $alta  = \App\Models\VocacionTuristicaTerritorio::UMBRAL_ALTA;

                        // valor 0 → izquierda, 3 → derecha
                        $punto = function (float $valor, float $radio) use ($cx, $cy): string {
                            $angulo = deg2rad(180 - $valor / 3 * 180);

                            return round($cx + $radio * cos($angulo), 2) . ',' . round($cy - $radio * sin($angulo), 2);
                        };

                        $sectores = [
                            ['de' => 0,      'a' => $media, 'nombre' => 'Baja',    'fondo' => '#ef4444', 'letra' => '#7f1d1d'],
                            ['de' => $media, 'a' => $alta,  'nombre' => 'Mediana', 'fondo' => '#facc15', 'letra' => '#92400e'],
                            ['de' => $alta,  'a' => 3,      'nombre' => 'Alta',    'fondo' => '#22c55e', 'letra' => '#14532d'],
                        ];
                    @endphp

                    {{-- Sin ancho fijo: en un teléfono la tarjeta lo recortaba. --}}
                    <svg class="w-full max-w-[560px] h-auto" viewBox="0 0 560 325" xmlns="http://www.w3.org/2000/svg">

                        @foreach($sectores as $s)
                            <path d="M {{ $punto($s['de'], $Ro) }} A {{ $Ro }},{{ $Ro }} 0 0,1 {{ $punto($s['a'], $Ro) }} L {{ $punto($s['a'], $Ri) }} A {{ $Ri }},{{ $Ri }} 0 0,0 {{ $punto($s['de'], $Ri) }} Z"
                                  fill="{{ $s['fondo'] }}" stroke="white" stroke-width="2"/>
                            @php $centro = ($s['de'] + $s['a']) / 2; @endphp
                            <text transform="translate({{ $punto($centro, ($Ro + $Ri) / 2) }}) rotate({{ round($centro / 3 * 180 - 90, 2) }})"
                                  text-anchor="middle" font-size="13" font-weight="bold" fill="{{ $s['letra'] }}">
                                <tspan x="0" dy="-16">{{ $s['nombre'] }}</tspan><tspan x="0" dy="17">Vocación</tspan><tspan x="0" dy="17">Turística</tspan>
                            </text>
                        @endforeach

                        @foreach([0, $media, $alta, 3] as $corte)
                            @php
                                [$x1, $y1] = explode(',', $punto($corte, $Ro + 5));
                                [$x2, $y2] = explode(',', $punto($corte, $Ro + 22));
                                [$tx, $ty] = explode(',', $punto($corte, $Ro + 40));
                            @endphp
                            <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}" stroke="#374151" stroke-width="2.5"/>
                            <text x="{{ $tx }}" y="{{ $ty }}" text-anchor="middle" dominant-baseline="middle" font-size="15" font-weight="bold" fill="#374151">{{ $corte }}</text>
                        @endforeach

                        {{-- Aguja --}}
                        <polygon points="{{ round($tipX,2) }},{{ round($tipY,2) }} {{ round($lx,2) }},{{ round($ly,2) }} {{ round($tailX,2) }},{{ round($tailY,2) }} {{ round($rx,2) }},{{ round($ry,2) }}"
                                 fill="#0f172a"/>

                        {{-- Pivote --}}
                        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="20" fill="#0f172a"/>
                        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="11" fill="white"/>

                        {{-- Valor --}}
                        <text x="{{ $cx }}" y="{{ $cy + 46 }}" text-anchor="middle" font-size="19" font-weight="bold" fill="#0f172a">
                            {{ number_format($vtt->vtt, 2) }}
                        </text>

                    </svg>

                    @php $rangos = \App\Models\VocacionTuristicaTerritorio::rangos(); @endphp

                    <div class="flex flex-wrap justify-center gap-x-8 gap-y-2 mt-2">
                        <span class="flex items-center gap-2 text-sm font-semibold text-red-600">
                            <span class="inline-block shrink-0 w-4 h-4 rounded-full bg-red-500"></span> Baja Vocación ({{ $rangos['baja'] }})
                        </span>
                        <span class="flex items-center gap-2 text-sm font-semibold text-yellow-600">
                            <span class="inline-block shrink-0 w-4 h-4 rounded-full bg-yellow-400"></span> Mediana Vocación ({{ $rangos['mediana'] }})
                        </span>
                        <span class="flex items-center gap-2 text-sm font-semibold text-green-600">
                            <span class="inline-block shrink-0 w-4 h-4 rounded-full bg-green-500"></span> Alta Vocación ({{ $rangos['alta'] }})
                        </span>
                    </div>
                </div>

                {{-- RESULTADO --}}
                <div class="w-full mx-auto p-8 rounded-xl border-4 text-center mb-10
                    {{ $vtt->vocacion_texto == 'Alta Vocación Turística'  ? 'border-green-500 bg-green-50'  :
                      ($vtt->vocacion_texto == 'Baja Vocación Turística'  ? 'border-red-500 bg-red-50'      :
                                                                            'border-yellow-500 bg-yellow-50') }}">
                    <p class="text-2xl text-gray-500 mb-1">Valor de Vocación Turística (VTT)</p>
                    <p class="text-7xl font-semibold mb-3
                        {{ $vtt->vocacion_texto == 'Alta Vocación Turística' ? 'text-green-600' :
                          ($vtt->vocacion_texto == 'Baja Vocación Turística' ? 'text-red-600'   : 'text-yellow-500') }}">
                        {{ number_format($vtt->vtt, 2) }}
                    </p>
                    <p class="text-3xl font-semibold uppercase tracking-wide
                        {{ $vtt->vocacion_texto == 'Alta Vocación Turística' ? 'text-green-700' :
                          ($vtt->vocacion_texto == 'Baja Vocación Turística' ? 'text-red-700'   : 'text-yellow-700') }}">
                        {{ $vtt->vocacion_texto }}
                    </p>
                    @if($vtt->exists)
                    <p class="text-sm text-gray-400 mt-4">
                        Reporte finalizado por {{ $vtt->user->name ?? 'Sistema' }} el {{ $vtt->created_at->format('d/m/Y') }}
                    </p>
                    @endif
                </div>

                {{-- TABLA RANGOS --}}
                <x-tabla-desplazable class="border border-gray-200 rounded-lg overflow-hidden mb-10 max-w-2xl mx-auto">
                    <table class="min-w-full text-sm text-center">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="border border-gray-200 p-3 font-medium">Resultado Obtenido</th>
                                <th class="border border-gray-200 p-3 font-medium">Zona</th>
                                <th class="border border-gray-200 p-3 font-medium text-left">Explicación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="bg-red-50">
                                <td class="border border-gray-200 p-3 font-semibold">{{ ucfirst($rangos['baja']) }}</td>
                                <td class="border border-gray-200 p-3 font-semibold text-red-600">Baja Vocación Turística</td>
                                <td class="border border-gray-200 p-3 text-left text-gray-600">El territorio no presenta las condiciones necesarias para desarrollar actividades turísticas.</td>
                            </tr>
                            <tr class="bg-yellow-50">
                                <td class="border border-gray-200 p-3 font-semibold">{{ ucfirst($rangos['mediana']) }}</td>
                                <td class="border border-gray-200 p-3 font-semibold text-yellow-600">Mediana Vocación Turística</td>
                                <td class="border border-gray-200 p-3 text-left text-gray-600">Cuenta con limitaciones para el desarrollo turístico, pero pueden trabajarse de manera conjunta.</td>
                            </tr>
                            <tr class="bg-green-50">
                                <td class="border border-gray-200 p-3 font-semibold">{{ ucfirst($rangos['alta']) }}</td>
                                <td class="border border-gray-200 p-3 font-semibold text-green-600">Alta Vocación Turística</td>
                                <td class="border border-gray-200 p-3 text-left text-gray-600">Presenta las condiciones necesarias para desarrollar actividades turísticas de forma eficiente.</td>
                            </tr>
                        </tbody>
                    </table>
                </x-tabla-desplazable>

                {{-- TABLA FINAL --}}
                <x-tabla-desplazable class="border border-gray-200 rounded-lg overflow-hidden mb-10 max-w-2xl mx-auto">
                    <table class="min-w-full text-sm text-center">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="border border-gray-200 p-3 font-medium">Lugar</th>
                                <th class="border border-gray-200 p-3 font-medium">Factores Intrínsecos</th>
                                <th class="border border-gray-200 p-3 font-medium">Factores Extrínsecos</th>
                                <th class="border border-gray-200 p-3 font-medium">Vocación Turística</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="border border-gray-200 p-3 font-semibold">{{ $zona->nombre }}</td>
                                <td class="border border-gray-200 p-3 font-semibold text-indigo-600">{{ number_format($vtt->fit, 2) }}</td>
                                <td class="border border-gray-200 p-3 font-semibold text-green-600">{{ number_format($vtt->fet, 2) }}</td>
                                <td class="border border-gray-200 p-3 font-semibold text-lg
                                    {{ $vtt->vocacion_texto == 'Alta Vocación Turística' ? 'text-green-600' :
                                      ($vtt->vocacion_texto == 'Baja Vocación Turística' ? 'text-red-600'   : 'text-yellow-500') }}">
                                    {{ number_format($vtt->vtt, 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </x-tabla-desplazable>

                {{-- DETALLE --}}
                <h4 class="text-lg font-semibold text-gray-900 mb-6">Detalle de Factores</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-10">
                    <div class="bg-indigo-50 p-6 rounded-lg border border-indigo-200">
                        <h5 class="text-lg font-bold text-indigo-800 mb-2">Factor Intrínseco (FIT)</h5>
                        <p class="text-5xl font-semibold text-indigo-600">{{ number_format($vtt->fit, 2) }}</p>
                        <p class="text-sm text-gray-600 mt-3">Promedio ponderado de Oferta, Infraestructura y Facilidades Turísticas.</p>
                        <a href="{{ route('operativo.evaluacion_fit.ponderacion', $zona->id) }}" class="mt-3 inline-block text-indigo-600 hover:underline text-sm font-semibold">Ver Tabla FIT →</a>
                    </div>
                    <div class="bg-green-50 p-6 rounded-lg border border-green-200">
                        <h5 class="text-lg font-bold text-green-800 mb-2">Factor Extrínseco (FET)</h5>
                        <p class="text-5xl font-semibold text-green-600">{{ number_format($vtt->fet, 2) }}</p>
                        <p class="text-sm text-gray-600 mt-3">Promedio ponderado de Demanda, Superestructura e Imagen del Sitio.</p>
                        <a href="{{ route('operativo.evaluacion_fet.ponderacion', $zona->id) }}" class="mt-3 inline-block text-green-600 hover:underline text-sm font-semibold">Ver Tabla FET →</a>
                    </div>
                </div>


            </x-tarjeta>
    </div>
</x-app-layout>
