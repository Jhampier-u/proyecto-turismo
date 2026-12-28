@props(['zona', 'diagnostico', 'producto'])

{{-- El avance de los dos módulos en la tarjeta de una zona, con el mismo peso.
     La frase de Producto es la de <x-avance-producto>, que lleva a su página. --}}
<div {{ $attributes->merge(['class' => 'space-y-4']) }}>
    <div>
        <p class="text-sm text-gray-600">Diagnóstico: {{ $diagnostico['hechas'] }} de {{ $diagnostico['total'] }}</p>
        <x-barra-avance :progreso="$diagnostico" class="mt-1.5" />
        <x-desglose-estados :progreso="$diagnostico" class="mt-2" />
    </div>
    @if($producto['total'] > 0)
        <div>
            <x-avance-producto :zona="$zona" :progreso="$producto" />
            <x-barra-avance :progreso="$producto" class="mt-1.5" />
        </div>
    @endif
</div>
