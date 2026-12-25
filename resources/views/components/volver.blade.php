@props(['href', 'a'])

{{-- Vuelve a la pantalla de la que cuelga esta, no a la última visitada: con el
     historial, después de guardar volvería al mismo formulario. :a es su nombre,
     para quien no ve la pantalla. --}}
<x-boton :href="$href" variante="secundario" tamano="compacto" data-volver
         aria-label="Volver a {{ $a }}" title="Volver a {{ $a }}" {{ $attributes->merge(['class' => 'shrink-0']) }}>
    <span aria-hidden="true">←</span> Volver
</x-boton>
