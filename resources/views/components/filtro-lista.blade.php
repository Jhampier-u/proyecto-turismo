@props(['nombre', 'etiqueta', 'todos', 'opciones', 'valor'])

{{-- $opciones: valor => texto. --}}
<select name="{{ $nombre }}" aria-label="{{ $etiqueta }}"
        class="flex-1 min-w-36 sm:flex-none sm:max-w-56 text-base border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
    <option value="">{{ $todos }}</option>
    @foreach($opciones as $clave => $texto)
        <option value="{{ $clave }}" @selected((string) $clave === $valor)>{{ $texto }}</option>
    @endforeach
</select>
