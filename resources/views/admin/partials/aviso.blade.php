{{-- Un aviso del panel. El color acompaña al texto, que dice lo mismo solo. --}}
@php
    $punto = [
        'sin_jefe'    => 'bg-red-500',
        'por_validar' => 'bg-amber-500',
        'parada'      => 'bg-gray-400',
    ][$aviso['tipo']];
@endphp
<li data-aviso="{{ $aviso['tipo'] }}" class="flex items-start gap-3 px-6 py-3">
    <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $punto }}" aria-hidden="true"></span>
    <p class="min-w-0 break-words text-base text-gray-700">
        <a href="{{ route('operativo.zona.panel', $aviso['zona']->id) }}"
           class="font-semibold text-indigo-700 hover:underline">{{ $aviso['zona']->nombre }}</a>
        <span class="block sm:inline sm:before:content-['—'] sm:before:mx-1">{{ $aviso['texto'] }}</span>
    </p>
</li>
