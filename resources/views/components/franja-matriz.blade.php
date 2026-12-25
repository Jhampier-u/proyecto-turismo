@props(['evaluacion'])

{{--
    Una sola franja donde antes había tres cajas: la línea de «Última
    edición», el banner de estado y la tarjeta de la escala.

    DERIVA el estado en vez de recibirlo. Las ocho vistas que la usan no se
    ponen de acuerdo en cómo llamarlo -siete dicen $estaConfirmado/$bloqueado
    y Potencialidad dice $isConfirmado/$soloLectura-, así que un prop booleano
    serían ocho oportunidades de pasarle el contrario. Con $evaluacion y el
    rol de quien mira, la respuesta es una sola y sale de aquí.

    TRES estados, no dos. Antes, una matriz validada pintaba el mismo verde
    para todos: quien no puede editarla leía «todo correcto» y descubría el
    bloqueo al final de la página. El verde queda para «validada y todavía
    puedes editarla»; cerrada se pinta neutro. CLAUDE.md recuerda que una fase
    anterior de este mismo rediseño pintó de verde un estado bloqueado.

    data-franja lleva el estado derivado para que los tests afirmen ESTE
    componente en concreto y no unas clases de Tailwind que comparten otros.

    Va en la cabecera, al lado del título: la pinta <x-cabecera-matriz>.
--}}

@php
    $confirmada = $evaluacion?->exists && $evaluacion->estado === 'confirmado';
    $esJefe     = auth()->user()->esJefe();

    $estado = match (true) {
        $confirmada && $esJefe => 'validada',
        $confirmada            => 'cerrada',
        default                => 'borrador',
    };

    // Clases enteras en cada rama: Tailwind purga las construidas por
    // concatenación. Mismo criterio que EstadoZona::ESTILOS_ESTADO.
    $estilos = [
        'borrador' => ['insignia' => 'bg-amber-100 text-amber-800 border-amber-200', 'etiqueta' => 'Borrador'],
        'validada' => ['insignia' => 'bg-green-100 text-green-800 border-green-200', 'etiqueta' => 'Validada'],
        'cerrada'  => ['insignia' => 'bg-gray-100 text-gray-700 border-gray-300',  'etiqueta' => 'Validada · solo lectura'],
    ][$estado];
@endphp

<div data-franja="{{ $estado }}" {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-4 gap-y-1 text-sm']) }}>
    <span class="inline-flex items-center border rounded-full px-2.5 py-0.5 {{ $estilos['insignia'] }}">{{ $estilos['etiqueta'] }}</span>

    @if($evaluacion?->exists && $evaluacion->user)
        <span class="sm:ml-auto text-gray-500">
            {{ $evaluacion->user->name }}, {{ $evaluacion->updated_at->diffForHumans() }}
        </span>
    @endif
</div>
