@props(['fila', 'zona' => null, 'veredicto' => null, 'tarea' => null])

@php
    // El color codifica SOLO el estado. La identidad la dan icono y nombre.
    // El mapa vive en EstadoZona porque <x-badge> pinta los mismos cinco
    // estados y dos copias se separan sin que nada falle.
    $estilos = \App\Servicios\EstadoZona::ESTILOS_ESTADO[$fila->estado];

    $bloqueada = in_array($fila->estado, ['bloqueada', 'no_incluida'], true);

    // La Vocación se calcula sola: usa el color de «validada», pero nadie la
    // validó y no cuenta en el avance, así que no puede decirlo.
    $derivada = $fila->detalle === 'Disponible';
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
                <x-badge :estado="$fila->estado">{{ $derivada ? 'Disponible' : '' }}</x-badge>
            @endif
        </p>
        @if(! $derivada && $detalle = $fila->detalleSinEstado())
            <p class="mt-0.5 text-sm text-gray-600">{{ $detalle }}</p>
        @endif

        @if($veredicto)
            <x-veredicto :veredicto="$veredicto" ajustable class="mt-1" />
        @endif

        @if($tarea && $fila->estado !== 'validada')
            <p class="mt-0.5 text-sm {{ $tarea->atrasada() ? 'text-red-700' : 'text-gray-600' }}">{{ $tarea->user_id === auth()->id() ? 'A tu cargo' : "A cargo de {$tarea->user->name}" }}{{ $tarea->vence_el ? ', ' . mb_strtolower($tarea->plazo()) : '' }}</p>
        @endif

        {{-- Sin botones desactivados: va el texto que dice en qué punto está. --}}
        @if($fila->avisoValidacion)
            <p class="mt-0.5 text-sm {{ $estilos['detalle'] }}">{{ $fila->avisoValidacion }}</p>
        {{-- Al jefe se le da la pista, no un botón: nadie valida sin mirar. --}}
        @elseif($fila->puedeValidar)
            <p class="mt-0.5 text-sm {{ $estilos['detalle'] }}">Lista para validar</p>
        @endif
    </div>

    @if($fila->url && $fila->accion)
        <x-boton :href="$fila->url" variante="secundario" tamano="compacto" class="shrink-0 min-w-[6.5rem] ml-14 sm:ml-0" :aria-label="$fila->accion . ': ' . $fila->nombre">{{ $fila->accion }}</x-boton>
    @endif
</div>
