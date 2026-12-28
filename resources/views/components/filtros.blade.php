@props(['accion', 'buscar', 'ejemplo', 'activo'])

{{-- La búsqueda y los filtros de una lista. Van en la dirección: se pueden
     compartir y no se pierden al pasar de página. --}}
<form method="GET" action="{{ $accion }}" {{ $attributes->merge(['class' => 'flex flex-wrap gap-3']) }}>
    <input type="search" name="buscar" value="{{ $buscar }}" placeholder="{{ $ejemplo }}" aria-label="{{ $ejemplo }}" maxlength="100"
           class="w-full sm:w-auto sm:flex-1 sm:min-w-64 text-base border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
    {{ $slot }}
    <x-boton>Buscar</x-boton>
    @if($activo)
        <x-boton :href="$accion" variante="secundario">Limpiar</x-boton>
    @endif
</form>
