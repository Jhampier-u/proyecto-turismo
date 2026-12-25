@props(['evaluacion', 'niveles' => null, 'neutra' => false])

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

    $niveles a null significa SIN ESCALA, y por eso el defecto no es 0/1/2
    como en la <x-leyenda-escala> que esto sustituye: con aquel defecto,
    «no tengo escala» y «tengo la escala corriente» se escribían igual, y
    Concentración e Irritación -que no tienen escala- habrían recibido una
    inventada. Valoración Territorial, que se apoyaba en ese defecto, ahora
    pasa la suya explícitamente.

    data-franja lleva el estado derivado para que los tests afirmen ESTE
    componente en concreto y no unas clases de Tailwind que comparten otros.

    Va dentro de la cabecera de la página, así que no pinta caja propia.

    La escala se pinta UNA VEZ por formulario, no una vez por criterio: con
    21 criterios -o 156, en Potencialidad- repetirla en cada uno sería ruido,
    y la tarjeta de cada criterio ya describe lo que significa ese nivel
    concreto para ese criterio concreto.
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

    // Indexadas por POSICIÓN, no por el valor del nivel: Valoración
    // Territorial usa 0/1/2, Paisaje usa 0/3/5 y FIT/FET usan cuatro niveles
    // (0-3). La de 4 evita repetir el verde a media escala.
    $paletas = [
        3 => ['bg-red-500', 'bg-amber-500', 'bg-green-500'],
        4 => ['bg-red-500', 'bg-orange-500', 'bg-amber-500', 'bg-green-500'],
        5 => ['bg-red-500', 'bg-orange-500', 'bg-amber-500', 'bg-lime-500', 'bg-green-500'],
        6 => ['bg-red-500', 'bg-orange-500', 'bg-amber-500', 'bg-yellow-500', 'bg-lime-500', 'bg-green-500'],
    ];

    if ($niveles !== null) {
        ksort($niveles);

        // Revienta en vez de adivinar, igual que <x-barra-lateral-formulario>
        // con :total/:respondidos. Los colores se consumen por POSICIÓN, así
        // que una escala de un tamaño sin paleta caería en la de 3 y se
        // saldría del array: un punto sin color y un aviso de PHP, en vez de
        // un error. Las matrices de hoy usan de 3 a 6 niveles; una nueva
        // que use otro número tiene que traer su paleta, no heredar una que
        // no le sirve.
        if (! isset($paletas[count($niveles)])) {
            throw new \InvalidArgumentException(
                '<x-franja-matriz>: no hay paleta para una escala de ' . count($niveles) . ' niveles.'
            );
        }

        // Neutra: escalas donde puntuar alto no es «mejor».
        $colores = $neutra ? array_fill(0, count($niveles), 'bg-indigo-400') : $paletas[count($niveles)];
    }
@endphp

<div data-franja="{{ $estado }}" class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
    <span class="inline-flex items-center border rounded-full px-2.5 py-0.5 font-medium {{ $estilos['insignia'] }}">{{ $estilos['etiqueta'] }}</span>

    @if($niveles !== null)
        @foreach($niveles as $nivel => $etiqueta)
            <span class="flex items-center gap-1.5 text-gray-700">
                <span class="w-2.5 h-2.5 rounded-full {{ $colores[$loop->index] }}" aria-hidden="true"></span>
                <span class="font-semibold">{{ $nivel }}</span>
                <span>{{ $etiqueta }}</span>
            </span>
        @endforeach
    @endif

    @if($evaluacion?->exists && $evaluacion->user)
        <span class="sm:ml-auto text-gray-500">
            {{ $evaluacion->user->name }}, {{ $evaluacion->updated_at->diffForHumans() }}
        </span>
    @endif

    {{-- La frase que sobrevive del párrafo de la escala: no explica cómo
         funciona el sistema -eso se aprende una vez- sino cómo se puntúa
         bien, que es lo que cambia el dato. Sin escala no tiene sentido. --}}
    @if($niveles !== null)
        <p class="w-full text-gray-500 xl:w-auto">
            Elige la descripción que coincide con el territorio, no el número.
        </p>
    @endif
</div>
