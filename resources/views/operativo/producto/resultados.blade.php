@php
    $tramos = [['Producto', route('operativo.producto.panel', $zona->id)]];
    if ($entrada['varias'] !== null) {
        $tramos[] = [$entrada['nombre'], route('operativo.producto.matriz.edit', [$zona->id, $evaluacion->matriz])];
    }
    $nombre = $evaluacion->nombre !== '' ? $evaluacion->nombre : $entrada['nombre'];
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" :tramos="[...$tramos, [$nombre, $evaluacion->ruta('edit')]]" actual="Resultados" />
        <x-cabecera-matriz :nombre="$nombre" :zona="$zona" apartado="Resultados" :evaluacion="$evaluacion" />
        @include('operativo.producto.pestanas', ['activa' => 'resultados'])
    </x-slot>

    <div class="py-6">
            @if($resultado === null)
                <x-matriz-sin-resultados :nombre="$nombre" :zona="$zona" :href="$evaluacion->ruta('edit')" />
            @else
                <x-flash-exito />
                <x-validacion :zona="$zona" :evaluacion="$evaluacion" />

                @foreach($resultado->bloques as $bloque)
                    {{-- Con dos ejes un radar es una línea, y con doce meses no
                         se lee: ahí bastan las barras. --}}
                    @php
                        $esEscala = $instrumento instanceof \App\Matrices\Producto\Escala;
                        $conRadar = $esEscala && count($bloque->barras) >= 3;
                        // Nombre y media, sin más columnas, es lo que ya dicen las barras.
                        $filas    = $bloque->barras && $esEscala && count($bloque->columnas) <= 2 ? [] : $bloque->filas;
                    @endphp
                    <x-tarjeta class="mb-6">
                        <h3 class="text-lg font-semibold text-gray-800">{{ $bloque->titulo }}</h3>
                        @if($bloque->veredicto)
                        <p class="mt-1 flex flex-wrap items-center gap-3">
                            <span class="text-3xl font-semibold text-gray-900 tabular-nums">{{ $bloque->veredicto->cifra }}</span>
                            @if($bloque->veredicto->lectura)<x-veredicto :veredicto="$bloque->veredicto" solo-lectura />@endif
                        </p>
                        @endif
                        @if($bloque->explicacion)<p class="mt-3 text-gray-700 max-w-prose">{{ $bloque->explicacion }}</p>@endif

                        {{-- En las escalas la tabla cabe al lado; las demás tienen celdas de texto largo. --}}
                        <div class="{{ $esEscala && $bloque->barras && $filas ? 'grid xl:grid-cols-2 gap-x-8 items-start' : '' }}">
                        @if($bloque->barras)
                            <div class="mt-6 min-w-0 {{ $conRadar ? 'grid gap-x-8 gap-y-6 items-center ' . ($filas ? 'sm:grid-cols-2' : 'sm:grid-cols-[1fr_2fr]') : '' }}">
                                @if($conRadar)<x-radar :barras="$bloque->barras" />@endif
                                <x-barras-resultado :barras="$bloque->barras" :numeradas="$conRadar" />
                            </div>
                        @endif

                        @if($filas)
                            <div class="min-w-0">
                            @include('operativo.producto.tabla', ['columnas' => $bloque->columnas, 'filas' => $filas])
                            </div>
                        @endif
                        </div>

                        @if($bloque->detalle)
                            <details class="mt-6">
                                <summary class="cursor-pointer text-sm text-indigo-700">Ver las {{ count($bloque->detalle['filas']) }} respuestas</summary>
                                @include('operativo.producto.tabla', $bloque->detalle)
                            </details>
                        @endif
                    </x-tarjeta>
                @endforeach

                @if($evaluacion->observaciones || $evaluacion->acciones_mejora)
                    <x-tarjeta class="mb-6">
                        @foreach(['Observaciones' => $evaluacion->observaciones, 'Acciones de mejora propuestas' => $evaluacion->acciones_mejora] as $titulo => $texto)
                            @if($texto)
                                <h3 class="font-semibold text-gray-800">{{ $titulo }}</h3>
                                <p class="mt-1 mb-4 text-gray-700 whitespace-pre-line max-w-prose">{{ $texto }}</p>
                            @endif
                        @endforeach
                    </x-tarjeta>
                @endif
            @endif
    </div>
</x-app-layout>
