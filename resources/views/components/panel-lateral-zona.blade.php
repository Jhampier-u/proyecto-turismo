@props(['zona', 'papel', 'progreso'])

{{-- Quién y qué es la zona, con el avance del módulo que se está viendo. --}}
<aside id="zona-panel-lateral" class="mb-6 lg:mb-0 lg:sticky lg:top-6 lg:self-start">
    <x-tarjeta>
        @php
            // 'equipo' va en teal, no en verde: verde es el
            // color de <x-badge estado="validada">
            // -EstadoZona::ESTILOS_ESTADO-, y las dos
            // píldoras conviven en esta misma tarjeta desde
            // que el progreso pasó a <x-desglose-estados>.
            $etiquetaPapel = [
                'admin'  => ['texto' => 'Administración', 'clase' => 'bg-blue-100 text-blue-800'],
                'jefe'   => ['texto' => 'Jefe de zona',   'clase' => 'bg-purple-100 text-purple-800'],
                'equipo' => ['texto' => 'Equipo',         'clase' => 'bg-teal-100 text-teal-800'],
            ][$papel];
        @endphp
        <span class="inline-flex text-sm font-medium px-3 py-1 rounded-full {{ $etiquetaPapel['clase'] }}">
            {{ $etiquetaPapel['texto'] }} · {{ auth()->user()->name }}
        </span>

        <dl class="mt-4 space-y-3 text-sm">
            <div>
                <dt class="text-gray-500">Lugar</dt>
                <dd class="text-gray-800 mt-0.5">📍 {{ $zona->lugar->nombre }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Jefe de zona</dt>
                <dd class="text-gray-800 mt-0.5">{{ $zona->jefe->name ?? 'Sin asignar' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Equipo</dt>
                <dd class="text-gray-800 mt-0.5">
                    {{ $zona->equipo->isNotEmpty() ? $zona->equipo->pluck('name')->join(', ') : 'Sin equipo asignado' }}
                </dd>
            </div>
            <div>
                <dt class="text-gray-500">Descripción</dt>
                <dd class="text-gray-800 mt-0.5">{{ $zona->descripcion ?? 'Sin descripción disponible.' }}</dd>
            </div>
        </dl>

        {{-- El desglose reemplaza la fracción «X de Y
             validadas» de antes, igual que ya hizo en el
             dashboard: sigue llevando la misma barra de
             porcentaje, y debajo las insignias que reparten
             validadas/borrador/sin empezar. --}}
        <div class="mt-5 pt-5 border-t border-gray-200">
            <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
                <div class="h-full bg-green-500 rounded-full"
                     style="width: {{ $progreso['total'] > 0 ? round($progreso['hechas'] / $progreso['total'] * 100) : 0 }}%"></div>
            </div>
            <x-desglose-estados :progreso="$progreso" class="mt-3" />
        </div>
    </x-tarjeta>
</aside>
