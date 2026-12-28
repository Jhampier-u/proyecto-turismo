@props(['zona', 'veredictos'])

@php
    $casillas = [
        'vtt'                    => 'Vocación',
        'potencialidad'          => 'Potencialidad',
        'valoracion_territorial' => 'Valoración',
        'paisaje'                => 'Paisaje',
        'percepcion'             => 'Percepción',
        'irritacion'             => 'Irritación',
    ];
    $recuentos = [
        'involucrados'  => 'Involucrados',
        'concentracion' => 'Concentración',
        'frecuentacion' => 'Frecuentación',
    ];
    $conDatos   = fn($titulo, $clave) => isset($veredictos[$clave]);
    $pendientes = collect($casillas + $recuentos)->intersectByKeys($veredictos)->reject($conDatos)->implode(', ');
    $casillas   = array_filter($casillas, $conDatos, ARRAY_FILTER_USE_BOTH);
    $recuentos  = array_filter($recuentos, $conDatos, ARRAY_FILTER_USE_BOTH);
@endphp

<x-tarjeta class="mb-6" id="diagnostico-zona">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h3 class="text-lg font-semibold text-gray-900">Diagnóstico de la zona</h3>
        <div class="flex flex-wrap gap-3">
            <x-boton :href="route('operativo.zona.excel', $zona->id)" variante="secundario">Descargar Excel</x-boton>
            <x-boton :href="route('operativo.zona.ficha', $zona->id)">Descargar ficha (PDF)</x-boton>
        </div>
    </div>

    @if($casillas)
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
            @foreach($casillas as $clave => $titulo)
                @php $v = $veredictos[$clave]; @endphp
                <div class="rounded-lg bg-gray-50 px-4 py-3">
                    <p class="text-sm text-gray-600">{{ $titulo }}</p>
                    <p class="mt-0.5 text-xl font-semibold text-gray-900 tabular-nums">{{ $v->cifra }}</p>
                    @if($v->lectura)
                        <x-veredicto :veredicto="$v" solo-lectura class="mt-1" />
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if($recuentos)
        <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-700">
            @foreach($recuentos as $clave => $titulo)
                <li>{{ $titulo }}: {{ $veredictos[$clave]->texto() }}</li>
            @endforeach
        </ul>
    @endif

    @if($pendientes !== '')
        <p class="mt-3 text-sm text-gray-600"><span>Resultado pendiente:</span> {{ $pendientes }}.</p>
    @endif
</x-tarjeta>
