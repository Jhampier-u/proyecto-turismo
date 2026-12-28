@props(['zona', 'progreso'])

{{-- Dónde está la zona, quién la lleva y el recuento del módulo que se está
     viendo. En una franja y no en columna: así las matrices usan todo el ancho.
     El avance en barra ya lo dan las pestañas de los módulos. --}}
<x-tarjeta :padding="false" id="zona-datos" class="mb-6 px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-x-10 gap-y-4">
    <dl class="flex flex-wrap gap-x-10 gap-y-3 text-sm">
        <div>
            <dt class="text-gray-500">Lugar</dt>
            <dd class="mt-0.5 text-gray-900">{{ collect([$zona->lugar->nombre, $zona->lugar->provincia?->nombre])->filter()->join(', ') }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Jefe de zona</dt>
            <dd class="mt-0.5 text-gray-900">{{ $zona->jefe->name ?? 'Sin asignar' }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Equipo</dt>
            <dd class="mt-0.5 text-gray-900">{{ $zona->equipo->isNotEmpty() ? $zona->equipo->pluck('name')->join(', ') : 'Sin equipo asignado' }}</dd>
        </div>
        @if($zona->descripcion)
            <div class="max-w-prose">
                <dt class="text-gray-500">Descripción</dt>
                <dd class="mt-0.5 text-gray-900">{{ $zona->descripcion }}</dd>
            </div>
        @endif
    </dl>

    <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
        <x-desglose-estados :progreso="$progreso" />
        @if(auth()->user()->esJefe())
            <x-boton :href="route('operativo.tareas.index', $zona->id)" variante="secundario" tamano="compacto">Repartir tareas</x-boton>
        @endif
    </div>
</x-tarjeta>
