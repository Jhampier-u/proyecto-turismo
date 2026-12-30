@props(['solicitudes'])

<ul class="divide-y divide-gray-200">
    @foreach($solicitudes as $solicitud)
        @php
            $matriz   = $solicitud->deLaMatriz();
            $devuelta = $solicitud->estado === 'devuelta';
            $texto    = $devuelta ? $solicitud->comentario : $solicitud->mensaje;
        @endphp
        <li class="py-4 flex flex-wrap items-center gap-x-6 gap-y-3">
            <div class="flex-1 basis-52 min-w-0">
                <p class="text-sm text-gray-600">{{ $solicitud->zona->nombre }}</p>
                <p class="text-base font-medium text-gray-900 [overflow-wrap:anywhere]">{{ $matriz->nombre() }}</p>
                <p class="mt-0.5 text-sm text-gray-600">{{ $devuelta ? ($solicitud->resueltaPor?->name ?? 'El Jefe de Zona') : ($solicitud->user?->name ?? 'El equipo') }}, {{ ($devuelta ? $solicitud->updated_at : $solicitud->created_at)->diffForHumans() }}</p>
                @if($solicitud->abierta() && $solicitud->cambios())
                    <p class="mt-1 text-sm text-amber-800">Cambió después de pedirla.</p>
                @endif
                @if($texto)
                    <p class="mt-1 max-w-prose text-sm text-gray-700 whitespace-pre-line [overflow-wrap:anywhere]">«{{ $texto }}»</p>
                @endif
            </div>
            <x-boton :href="$matriz->url()" variante="secundario" tamano="compacto" class="min-w-[5.5rem]" aria-label="{{ $devuelta ? 'Corregir' : 'Revisar' }} {{ $matriz->nombre() }}, en {{ $solicitud->zona->nombre }}">{{ $devuelta ? 'Corregir' : 'Revisar' }}</x-boton>
        </li>
    @endforeach
</ul>
