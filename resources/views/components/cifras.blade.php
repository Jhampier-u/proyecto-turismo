@props(['cifras'])

{{-- El resumen de una lista: cada cifra lleva a la lista ya filtrada. Un cero no se pinta. --}}
<p data-cifras {{ $attributes->merge(['class' => 'mb-6 flex flex-wrap gap-x-6 gap-y-2 text-base text-gray-700']) }}>
    @foreach($cifras as [$cuantos, $uno, $varios, $url])
        @if($cuantos > 0)
            <a href="{{ $url }}" class="text-indigo-700 hover:underline">{{ $cuantos }} {{ $cuantos === 1 ? $uno : $varios }}</a>
        @endif
    @endforeach
</p>
