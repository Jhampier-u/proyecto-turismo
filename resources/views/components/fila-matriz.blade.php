@props(['fila', 'zona' => null, 'veredicto' => null])

@php
    // El color codifica SOLO el estado. La identidad la dan icono y nombre.
    // El mapa vive en EstadoZona porque <x-badge> pinta los mismos cinco
    // estados y dos copias se separan sin que nada falle.
    $estilos = \App\Servicios\EstadoZona::ESTILOS_ESTADO[$fila->estado];

    $bloqueada = $fila->estado === 'bloqueada';
@endphp

<div class="flex flex-wrap sm:flex-nowrap items-center gap-x-4 gap-y-3 py-3 border-t border-gray-200">
    <span class="shrink-0 w-10 h-10 flex items-center justify-center rounded-lg bg-gray-50">
        <x-icono :nombre="$bloqueada ? 'candado' : $fila->icono" class="w-5 h-5 {{ $estilos['icono'] }}" />
    </span>

    <div class="flex-1 basis-48 min-w-0">
        @if($zona)
            <p class="text-sm text-gray-600">{{ $zona->nombre }}</p>
        @endif
        <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span class="text-base font-medium {{ $bloqueada ? 'text-gray-500' : 'text-gray-900' }}">{{ $fila->nombre }}</span>
            {{-- «Sin estado» no es información: el inventario no se valida. --}}
            @if($fila->estado !== 'sin_estado')
                <x-badge :estado="$fila->estado" />
            @endif
        </p>
        @if($detalle = $fila->detalleSinEstado())
            <p class="mt-0.5 text-sm text-gray-600">{{ $detalle }}</p>
        @endif

        {{-- Por debajo de 2xl el resultado va bajo el detalle y puede partirse
             en líneas: a su ancho natural (hasta ~460px) aplastaba la columna
             del nombre, y a 1280px todavía partía el detalle en dos. --}}
        @if($veredicto)
            <x-veredicto :veredicto="$veredicto" ajustable class="mt-1 2xl:hidden" />
        @endif

        {{-- Sin botones desactivados: donde el equipo no puede validar, va el
             texto que dice quién lo hace. --}}
        @if($fila->avisoValidacion)
            <p class="mt-0.5 text-sm font-medium {{ $estilos['detalle'] }}">{{ $fila->avisoValidacion }}</p>
        @endif

        {{-- La máquina de estados vive en el formulario de la matriz
             (accion_estado=confirmado): no hay ruta para validar desde aquí,
             así que al jefe se le da la pista, no un botón que no lleva a
             ningún sitio. --}}
        @if($fila->puedeValidar)
            <p class="mt-0.5 text-sm font-medium {{ $estilos['detalle'] }}">Lista para validar</p>
        @endif
    </div>

    {{-- Desde 2xl, el resultado de la matriz validada va junto al botón, en
         una sola línea. --}}
    @if($veredicto)
        <x-veredicto :veredicto="$veredicto" class="hidden 2xl:inline-flex shrink-0" />
    @endif

    @if($fila->url && $fila->accion)
        <x-boton :href="$fila->url" variante="secundario" tamano="compacto" class="shrink-0 min-w-[6.5rem] ml-14 sm:ml-0" :aria-label="$fila->accion . ': ' . $fila->nombre">{{ $fila->accion }}</x-boton>
    @endif
</div>
