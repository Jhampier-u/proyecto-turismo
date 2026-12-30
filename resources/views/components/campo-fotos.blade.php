@props(['nombre'])

{{-- Reduce las fotos en el propio aparato antes de subirlas (reducir_fotos.js). --}}
<div x-data="reducirFotos">
    <input type="file" name="{{ $nombre }}" accept="image/jpeg,image/png,image/webp" x-on:change="elegir($event)" {{ $attributes->class('w-full cursor-pointer') }}>
    <p class="mt-2 text-sm text-gray-600" aria-live="polite" x-text="preparando ? 'Preparando las fotos. Espera un momento.' : 'JPG, PNG o WebP. Las grandes se reducen solas.'">JPG, PNG o WebP. Las grandes se reducen solas.</p>
</div>
