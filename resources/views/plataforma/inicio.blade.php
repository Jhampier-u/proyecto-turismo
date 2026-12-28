<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-4">
            <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Inicio</h2>
            <x-boton :href="route('plataforma.clientes.create')">+ Nuevo cliente</x-boton>
        </div>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />
        <x-enlace-invitacion />

        @if(! $hayClientes)
            <x-tarjeta>
                <p class="text-base text-gray-900">Todavía no hay clientes.</p>
                <p class="mt-1 text-sm text-gray-600">Crea el primero e invita a la persona que lo va a administrar.</p>
            </x-tarjeta>
        @else
            <div class="grid grid-cols-3 gap-3 sm:gap-6 mb-6">
                @foreach([
                    [$cifras['activos'], $cifras['activos'] === 1 ? 'Cliente activo' : 'Clientes activos'],
                    [$cifras['zonas'], $cifras['zonas'] === 1 ? 'Zona' : 'Zonas'],
                    [$cifras['personas'], $cifras['personas'] === 1 ? 'Persona' : 'Personas'],
                ] as [$cifra, $texto])
                    <x-tarjeta :padding="false" class="p-4 sm:p-6">
                        <p class="text-3xl font-semibold text-gray-900">{{ $cifra }}</p>
                        <p class="text-sm sm:text-base text-gray-700 mt-1">{{ $texto }}</p>
                    </x-tarjeta>
                @endforeach
            </div>

            <div class="grid gap-6 xl:grid-cols-2 items-start">
                @if($atencion->isNotEmpty())
                    <x-tarjeta :padding="false" class="px-6 pt-5 pb-2">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Necesita atención</h3>
                        <ul class="divide-y divide-gray-200">
                            @foreach($atencion as ['cliente' => $cliente, 'texto' => $texto])
                                <li class="py-3">
                                    <a href="{{ route('plataforma.clientes.show', $cliente) }}" class="text-base text-indigo-700 hover:underline">{{ $cliente->nombre }}</a>
                                    <p class="text-sm text-gray-600">{{ $texto }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </x-tarjeta>
                @endif

                @if($renovar->isNotEmpty())
                    <x-tarjeta :padding="false" class="px-6 pt-5 pb-2">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Licencias por renovar</h3>
                        <ul class="divide-y divide-gray-200">
                            @foreach($renovar as $cliente)
                                <li class="py-3 flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
                                    <div class="min-w-0">
                                        <a href="{{ route('plataforma.clientes.show', $cliente) }}" class="text-base text-indigo-700 hover:underline">{{ $cliente->nombre }}</a>
                                        <p class="text-sm {{ $cliente->licencia?->vencida() ? 'text-red-700' : 'text-gray-600' }}">{{ $cliente->licencia?->situacion() ?? 'Sin licencia: lo usa todo, sin límites.' }}</p>
                                    </div>
                                    <x-boton :href="route('plataforma.clientes.licencia', $cliente)" variante="secundario" tamano="compacto" :aria-label="'Licencia de ' . $cliente->nombre">{{ $cliente->licencia ? 'Renovar' : 'Poner licencia' }}</x-boton>
                                </li>
                            @endforeach
                        </ul>
                    </x-tarjeta>
                @endif

                @if($clientes->isNotEmpty())
                    <x-tarjeta :padding="false" class="px-6 pt-5 pb-2">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Uso por cliente</h3>
                        <ul class="divide-y divide-gray-200">
                            @foreach($clientes as $cliente)
                                @php $suyo = $uso->get($cliente->id); @endphp
                                <li class="py-3 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                                    <a href="{{ route('plataforma.clientes.show', $cliente) }}" class="text-base text-indigo-700 hover:underline">{{ $cliente->nombre }}</a>
                                    <p class="text-sm text-gray-600">
                                        {{ $suyo === null ? 'Sin actividad todavía' : 'Última actividad ' . $suyo['ultima']->diffForHumans() }}{{ $suyo && $suyo['personas'] > 0 ? ", {$suyo['personas']} " . ($suyo['personas'] === 1 ? 'persona' : 'personas') . ' en los últimos 30 días' : '' }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    </x-tarjeta>
                @endif

                @if($invitaciones->isNotEmpty())
                    <x-tarjeta><x-invitaciones-pendientes :invitaciones="$invitaciones" con-cliente /></x-tarjeta>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
