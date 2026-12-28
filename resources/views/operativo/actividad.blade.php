<x-app-layout>
    <x-slot name="header">
        @if(auth()->user()->esAdmin())
            <x-volver :href="route('admin.dashboard')" a="Panel de administración" class="mb-3" />
        @else
            <x-migas actual="Actividad" />
        @endif
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Actividad</h2>
    </x-slot>

    <div class="py-6">
        @if($zonas->count() > 1)
            <form method="GET" class="mb-6 flex flex-wrap gap-3">
                <select name="zona" aria-label="Zona" class="flex-1 min-w-48 max-w-md text-base border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">Todas las zonas</option>
                    @foreach($zonas as $una)
                        <option value="{{ $una->id }}" @selected($zona?->is($una))>{{ $una->nombre }}</option>
                    @endforeach
                </select>
                <x-boton>Ver</x-boton>
            </form>
        @endif

        @if($actividad->isEmpty())
            <p class="text-base text-gray-600">Aquí verás quién edita, valida o reabre cada matriz.</p>
        @else
            <x-tarjeta :padding="false" class="px-6 py-2"><x-lista-actividad :actividad="$actividad" /></x-tarjeta>
            <div class="mt-4">{{ $actividad->links() }}</div>
        @endif
    </div>
</x-app-layout>
