@props(['zona', 'progreso'])

{{-- El segundo módulo en las listas de zonas: una línea, porque las insignias
     y la barra de esas listas son las de Diagnóstico. --}}
@if($progreso['total'] > 0)
<p {{ $attributes->merge(['class' => 'text-sm text-gray-600']) }}>
    <a href="{{ route('operativo.producto.panel', $zona->id) }}" class="hover:text-gray-900 hover:underline">
        Producto: {{ $progreso['hechas'] }} de {{ $progreso['total'] }}@if($progreso['borradores'] > 0), {{ $progreso['borradores'] }} en borrador @endif
    </a>
</p>
@endif
