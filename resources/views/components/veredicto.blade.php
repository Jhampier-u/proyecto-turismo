@props(['veredicto', 'soloLectura' => false, 'ajustable' => false])

@php
    // Mismo reparto de color que EstadoZona::ESTILOS_ESTADO usa para los
    // estados, pero con significado distinto: aquí verde es «buen resultado»,
    // no «validada». Por eso es una etiqueta aparte y no un <x-badge>. Es un
    // significado distinto y deliberado: la etiqueta lleva siempre texto, así
    // que el color nunca es lo único que informa.
    $clase = [
        'bueno'  => 'bg-green-100 text-green-800',
        'medio'  => 'bg-amber-100 text-amber-800',
        'bajo'   => 'bg-red-100 text-red-800',
        'neutro' => 'bg-gray-100 text-gray-700',
    ][$veredicto->tono];

    // Las lecturas largas («Territorio a Priorizar para el Turismo IV») no
    // caben en una píldora de una línea: si la etiqueta ha de ajustarse al
    // ancho, se parte en líneas y pierde la forma de píldora. Se decide aquí,
    // y no añadiendo clases desde fuera, porque con Tailwind el orden en el
    // CSS, no en el atributo, manda y whitespace-nowrap ganaría.
    $ajusta = $soloLectura || $ajustable;
    $forma  = $ajusta ? 'whitespace-normal rounded-lg text-left' : 'whitespace-nowrap rounded-full';

    $texto = $soloLectura ? ($veredicto->lectura ?? $veredicto->cifra) : $veredicto->texto();
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center text-sm font-semibold px-2.5 py-0.5 {$forma} {$clase}"]) }}>
    {{ $texto }}
</span>
