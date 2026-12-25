@php
    $uno    = $entrada['varias']['uno'];
    $muchos = $entrada['varias']['muchos'];
    $esJefe = auth()->user()->esJefe();
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" :tramos="[['Producto', route('operativo.producto.panel', $zona->id)]]" :actual="$entrada['nombre']" />
        <x-cabecera-matriz :nombre="$entrada['nombre']" :zona="$zona" />
    </x-slot>

    <div class="py-6 sm:py-8">
            <x-flash-exito />

            <x-tarjeta class="mb-6">
                <form method="POST" action="{{ route('operativo.producto.matriz.update', [$zona->id, $matriz]) }}">
                    @csrf
                    <x-aviso-cambios />
                    <label for="nombre" class="block text-base font-semibold text-gray-900">¿Qué {{ $uno }} vas a evaluar?</label>
                    <p class="text-sm text-gray-600 mt-0.5">Cada {{ $uno }} lleva su propia evaluación y se valida por separado.</p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <input type="text" name="nombre" id="nombre" value="{{ old('nombre') }}" maxlength="150" required
                               placeholder="Nombre"
                               class="flex-1 min-w-[12rem] border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                        <x-boton>Añadir y evaluar</x-boton>
                    </div>
                    @error('nombre')<p class="text-sm text-red-600 mt-2 font-medium">{{ $message }}</p>@enderror
                </form>
            </x-tarjeta>

            @if($evaluaciones->isEmpty())
                <p class="text-gray-600">Todavía no hay {{ $muchos }} en esta zona.</p>
            @else
                <x-tarjeta :padding="false" class="px-6">
                    <ul class="divide-y divide-gray-200">
                        @foreach($evaluaciones as $evaluacion)
                            @php
                                $avance    = $evaluacion->instrumento()->avance($evaluacion->respuestas);
                                $validada  = $evaluacion->validada();
                                $resultado = $evaluacion->resultado();
                            @endphp
                            <li class="py-4 flex flex-wrap items-center gap-x-4 gap-y-3">
                                <div class="flex-1 min-w-[14rem]">
                                    <p class="text-base font-medium text-gray-900 [overflow-wrap:anywhere]">{{ $evaluacion->nombre }}</p>
                                    <p class="mt-1 text-sm text-gray-600">
                                        <x-badge :estado="$validada ? 'validada' : 'borrador'" />
                                        <span class="ml-1">{{ $avance['respondidos'] }} de {{ $avance['total'] }} respondidos{{ \App\Servicios\EstadoZona::firma($evaluacion) }}</span>
                                    </p>
                                    @if($resultado)
                                        <x-veredicto :veredicto="$resultado->resumen()" ajustable class="mt-2" />
                                    @endif
                                </div>
                                <div class="flex gap-2">
                                    @if($resultado)
                                        <x-boton :href="$evaluacion->ruta('resultados')" variante="secundario">Resultados</x-boton>
                                    @endif
                                    @if(! $validada || $esJefe)
                                        <x-boton :href="$evaluacion->ruta('edit')" variante="secundario">{{ $validada ? 'Editar' : 'Continuar' }}</x-boton>
                                        <form method="POST" action="{{ route('operativo.producto.evaluacion.destroy', [$zona->id, $matriz, $evaluacion->id]) }}"
                                              data-confirmar="Se borrarán todas sus respuestas. Esta acción no se puede deshacer."
                                              data-confirmar-titulo="¿Eliminar «{{ $evaluacion->nombre }}»?"
                                              data-confirmar-boton="Eliminar"
                                              data-confirmar-peligro>
                                            @csrf @method('DELETE')
                                            <x-boton variante="secundario" class="text-red-700" aria-label="Eliminar {{ $evaluacion->nombre }}">Eliminar</x-boton>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-tarjeta>
            @endif
    </div>
</x-app-layout>
