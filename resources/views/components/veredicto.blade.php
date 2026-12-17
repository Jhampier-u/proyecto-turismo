@props(['veredicto', 'soloLectura' => false])

@php
    // Mismo reparto de color que EstadoZona::ESTILOS_ESTADO usa para los
    // estados, pero con significado distinto: aquí verde es «buen resultado»,
    // no «validada». Por eso es una etiqueta aparte y no un <x-badge>.
    $clase = [
        'bueno'  => 'bg-green-100 text-green-800',
        'medio'  => 'bg-amber-100 text-amber-800',
        'bajo'   => 'bg-red-100 text-red-800',
        'neutro' => 'bg-gray-100 text-gray-700',
    ][$veredicto->tono];

    $texto = $soloLectura ? ($veredicto->lectura ?? $veredicto->cifra) : $veredicto->texto();
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center text-sm font-semibold px-2.5 py-0.5 rounded-full whitespace-nowrap {$clase}"]) }}>
    {{ $texto }}
</span>
