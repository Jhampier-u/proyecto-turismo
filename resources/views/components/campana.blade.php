@props(['sinLeer'])

<a href="{{ route('avisos.index') }}" aria-label="Avisos{{ $sinLeer > 0 ? ": {$sinLeer} sin leer" : '' }}" title="Avisos"
   {{ $attributes->merge(['class' => 'relative inline-flex items-center justify-center w-10 h-10 rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500']) }}>
    <x-icono nombre="campana" class="w-6 h-6" />
    @if($sinLeer > 0)
        <span aria-hidden="true" class="absolute top-0.5 right-0 min-w-[1.25rem] h-5 px-1 inline-flex items-center justify-center rounded-full bg-red-600 text-white text-xs tabular-nums">{{ $sinLeer > 99 ? '99+' : $sinLeer }}</span>
    @endif
</a>
