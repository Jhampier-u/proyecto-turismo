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
            <x-tarjeta :padding="false" class="px-6"><x-lista-solicitudes :solicitudes="$solicitudes" /></x-tarjeta>
        @endif
    </div>
</x-app-layout>
