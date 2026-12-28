@props(['titulo', 'detalle' => null])

{{-- Una línea de lista: qué es a la izquierda, qué se puede hacer con ello a la derecha. --}}
<li {{ $attributes->merge(['class' => 'py-3 flex flex-wrap items-center justify-between gap-x-6 gap-y-2']) }}>
    <div class="min-w-0 flex-1 basis-48">
        <p class="text-base text-gray-900 [overflow-wrap:anywhere]">{{ $titulo }}</p>
        @if($detalle)<p class="text-sm text-gray-600 [overflow-wrap:anywhere]">{{ $detalle }}</p>@endif
    </div>
    <div class="flex flex-wrap gap-2">{{ $slot }}</div>
</li>
