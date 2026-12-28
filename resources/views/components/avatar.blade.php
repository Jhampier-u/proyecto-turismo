@props(['user', 'tamano' => 'normal'])

{{-- La foto sobre las iniciales: si el archivo falta, quedan ellas. Siempre va
     junto al nombre, así que no se anuncia aparte. --}}
@php
    $clases = ['pequeno' => 'w-8 h-8 text-xs', 'normal' => 'w-10 h-10 text-sm', 'grande' => 'w-20 h-20 text-2xl'][$tamano];
@endphp

<span aria-hidden="true" {{ $attributes->merge(['class' => "relative shrink-0 inline-flex items-center justify-center overflow-hidden rounded-full bg-indigo-100 text-indigo-800 {$clases}"]) }}>
    {{ $user?->iniciales() ?? '—' }}
    @if($user?->foto_path)
        <img src="{{ Storage::url($user->foto_path) }}" alt="" class="absolute inset-0 h-full w-full object-cover" onerror="this.remove()">
    @endif
</span>
