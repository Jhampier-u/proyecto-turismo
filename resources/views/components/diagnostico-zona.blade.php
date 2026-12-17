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
@endphp

<x-tarjeta class="mb-6" id="diagnostico-zona">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h3 class="text-lg font-semibold text-gray-800">Diagnóstico de la zona</h3>
        <x-boton :href="route('operativo.zona.ficha', $zona->id)">Descargar ficha (PDF)</x-boton>
    </div>

    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
        @foreach($casillas as $clave => $titulo)
            @php $v = $veredictos[$clave] ?? null; @endphp
            <div class="rounded-lg border border-gray-200 p-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $titulo }}</p>
                @if($v)
                    <p class="text-lg font-bold text-gray-900 mt-1">{{ $v->cifra }}</p>
                    @if($v->lectura)
                        <x-veredicto :veredicto="$v" solo-lectura class="mt-1" />
                    @endif
                @else
                    <p class="text-sm text-gray-400 mt-1">pendiente</p>
                @endif
            </div>
        @endforeach
    </div>

    <p class="mt-3 text-sm text-gray-600">
        @foreach($recuentos as $clave => $titulo)
            @php $v = $veredictos[$clave] ?? null; @endphp
            <span class="whitespace-nowrap">{{ $titulo }}: {{ $v ? $v->texto() : 'pendiente' }}</span>@if(! $loop->last) · @endif
        @endforeach
    </p>
</x-tarjeta>
