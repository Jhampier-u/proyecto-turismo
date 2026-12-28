<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('dashboard')" a="Inicio" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Por validar</h2>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />

        @if($solicitudes->isEmpty())
            <p class="text-base text-gray-600">Nadie te ha pedido validar una matriz.</p>
        @else
            <x-tarjeta :padding="false" class="px-6">
                <ul class="divide-y divide-gray-200">
                    @foreach($solicitudes as $solicitud)
                        @php $matriz = $solicitud->deLaMatriz(); @endphp
                        <li class="py-4 flex flex-wrap items-center gap-x-6 gap-y-3">
                            <div class="flex-1 basis-64 min-w-0">
                                <p class="text-sm text-gray-600">{{ $solicitud->zona->nombre }}</p>
                                <p class="text-base font-medium text-gray-900 [overflow-wrap:anywhere]">{{ $matriz->nombre() }}</p>
                                <p class="mt-0.5 text-sm text-gray-600">{{ $solicitud->user?->name ?? 'El equipo' }}, {{ $solicitud->created_at->diffForHumans() }}</p>
                                @if($solicitud->mensaje)
                                    <p class="mt-1 max-w-prose text-sm text-gray-700 whitespace-pre-line [overflow-wrap:anywhere]">«{{ $solicitud->mensaje }}»</p>
                                @endif
                            </div>
                            <x-boton :href="$matriz->url()" variante="secundario" aria-label="Revisar {{ $matriz->nombre() }}, en {{ $solicitud->zona->nombre }}">Revisar</x-boton>
                        </li>
                    @endforeach
                </ul>
            </x-tarjeta>
        @endif
    </div>
</x-app-layout>
