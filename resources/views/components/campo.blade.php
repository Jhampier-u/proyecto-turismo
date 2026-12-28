@props(['nombre', 'etiqueta', 'tipo' => 'text', 'valor' => null, 'bolsa' => 'default', 'ayuda' => null, 'id' => null])

{{-- Etiqueta, entrada y error juntos. Las contraseñas nunca se vuelven a pintar. --}}
@php $id ??= $nombre; $fallos = $errors->getBag($bolsa)->get($nombre); @endphp

<div>
    <label for="{{ $id }}" class="block text-sm text-gray-700 mb-2">{{ $etiqueta }}</label>
    <input type="{{ $tipo }}" id="{{ $id }}" name="{{ $nombre }}"
           @if($tipo !== 'password') value="{{ old($nombre, $valor) }}" @endif
           @if($fallos) aria-invalid="true" @endif
           {{ $attributes->merge(['class' => 'w-full border-gray-300 rounded-md shadow-sm text-base focus:ring-indigo-500 focus:border-indigo-500']) }}>
    @if($ayuda)<p class="mt-1.5 text-sm text-gray-500">{{ $ayuda }}</p>@endif
    <x-input-error :messages="$fallos" class="mt-2" />
</div>
