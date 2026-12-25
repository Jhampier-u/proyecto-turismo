{{-- Las dos caras de una evaluación, como <x-pestanas-matriz> en Diagnóstico.
     Recibe $evaluacion, $avance y $activa. --}}
@php
    $estiloActiva   = 'border-indigo-600 text-indigo-700 font-medium';
    $estiloInactiva = 'border-transparent text-gray-600 hover:text-gray-900 hover:border-gray-300';
@endphp

<div class="border-b border-gray-200 mb-6 flex gap-6">
    <a href="{{ $evaluacion->ruta('edit') }}"
       class="pb-3 border-b-2 text-base {{ $activa === 'formulario' ? $estiloActiva : $estiloInactiva }}">Formulario</a>

    @if($evaluacion->exists && $avance['respondidos'] >= $avance['total'])
        <a href="{{ $evaluacion->ruta('resultados') }}"
           class="pb-3 border-b-2 text-base {{ $activa === 'resultados' ? $estiloActiva : $estiloInactiva }}">Resultados</a>
    @else
        <span class="pb-3 border-b-2 border-transparent text-base text-gray-400 flex items-center gap-2">
            <x-icono nombre="candado" class="w-4 h-4" />
            Resultados
            <span class="text-sm">— {{ $avance['respondidos'] }} de {{ $avance['total'] }} respondidos</span>
        </span>
    @endif
</div>
