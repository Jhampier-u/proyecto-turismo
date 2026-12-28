<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('dashboard')" a="Inicio" class="mb-3" />
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Avisos</h2>
            @if($avisos->contains(fn ($aviso) => $aviso->leido_at === null))
                <form method="POST" action="{{ route('avisos.leer') }}">
                    @csrf @method('PATCH')
                    <x-boton variante="secundario">Marcar todos como leídos</x-boton>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />

        @if($avisos->isEmpty())
            <p class="text-base text-gray-600">No tienes avisos.</p>
        @else
            <x-tarjeta :padding="false" class="overflow-hidden">
                <ul class="divide-y divide-gray-200">
                    @foreach($avisos as $aviso)
                        @php $nuevo = $aviso->leido_at === null; @endphp
                        <li @class(['bg-indigo-50' => $nuevo])>
                            <a href="{{ route('avisos.abrir', $aviso) }}" class="block px-6 py-4 hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500">
                                <span class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                                    <span class="min-w-0 flex-1 basis-64 text-base text-gray-900 [overflow-wrap:anywhere]">
                                        @if($nuevo)<span class="sr-only">Sin leer:</span>@endif
                                        {{ $aviso->texto }}
                                    </span>
                                    <span class="text-sm text-gray-600">{{ $aviso->created_at->diffForHumans() }}</span>
                                </span>
                                @if($aviso->detalle)
                                    <span class="mt-1 block max-w-prose text-sm text-gray-700 whitespace-pre-line [overflow-wrap:anywhere]">«{{ $aviso->detalle }}»</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-tarjeta>
            <div class="mt-6">{{ $avisos->links() }}</div>
        @endif
    </div>
</x-app-layout>
