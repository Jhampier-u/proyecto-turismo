@props(['campo', 'criterio', 'bloqueado' => false, 'activoExpr' => null, 'paleta' => 'valoracion'])

{{--
    Variante compacta de <x-criterio-escala> para criterios cuyas opciones son
    etiquetas de una o dos palabras. En pantallas anchas van dos por fila, con
    las respuestas bajo la pregunta; en las medianas, uno por fila con las
    respuestas al lado. La rejilla y las líneas que los separan son de quien los
    contiene: <x-seccion-formulario columnas>.

    El color solo aparece en la respuesta elegida: con todas pintadas, una
    página de 34 criterios era un arcoíris donde no se veía qué estaba marcado.

    El color no se deduce del número sino de la POSICIÓN en la escala: el valor
    más bajo del criterio va en rojo y el más alto en verde. Eso hace que
    Conflictos Paisajísticos —donde 5 es «Controlado» y 0 es «Afectado»— quede
    bien sin ningún caso especial.

    El estado vive en el `x-data` de la sección que envuelve al componente.

    $activoExpr es opcional y aditivo: Paisaje, FIT, FET y Percepción nunca lo
    pasan, así que para ellas nada cambia -ni una clase, ni un atributo nuevo
    en el HTML-. Solo Potencialidad lo usa, para su configuración de campos
    activos: :bloqueado ya es estático (fijado por PHP al renderizar, según
    rol/estado), pero "activo" es reactivo en el cliente -un Jefe activa o
    desactiva un campo sin recargar la página-, así que necesita su propio
    x-bind:disabled en vez de otro @disabled(). $activoExpr es la expresión
    Alpine que evalúa a "está activo" en el x-data de quien lo use -en
    Potencialidad, "states['campo']"-; el componente no conoce esa variable,
    solo la referencia por nombre.

    'descripciones' en $criterio es opcional y aditivo, igual
    que $activoExpr: hoy solo las traen FIT y FET. Las frases van todas en el
    HTML, apiladas en la misma celda de una rejilla y con `invisible` en vez
    de ocultas con x-show: así el hueco mide siempre lo que la más larga, y
    pasar el ratón por los botones no hace saltar los criterios de abajo.

    'detalle' dice qué mira el criterio. Una frase corta se ve bajo el nombre; un
    párrafo va plegado, porque para responder casi nunca hace falta releerlo.

    paleta="neutra" pinta todos los niveles del mismo color. Es para escalas
    que describen en vez de valorar: en Involucrados, un actor con poco poder
    no está «mal», y el rojo diría que sí.
--}}

@php
    // Clases completas por posición. Tailwind purga las que no aparezcan
    // literalmente, así que no pueden construirse por concatenación.
    //
    // Paleta según el número de niveles, no una sola fija: Paisaje y
    // ValoracionTerritorial usan 3 (rojo→ámbar→verde, sin cambios); FIT y FET
    // nombran igual sus 4 niveles (Nulo/Bajo/Medio/Alto), y reutilizar la
    // paleta de 3 habría dejado un índice sin definir en el cuarto nivel, o
    // habría corrido el verde -"lo mejor"- a media escala. Las dos progresan
    // de la posición peor a la mejor porque en ambos instrumentos el valor
    // más alto es siempre el mejor -ver App\Matrices\Fit y App\Matrices\Fet-.
    $paletas = [
        3 => [
            0 => ['activo' => 'bg-red-100 border-red-700 text-red-900'],
            1 => ['activo' => 'bg-amber-100 border-amber-700 text-amber-900'],
            2 => ['activo' => 'bg-green-100 border-green-700 text-green-900'],
        ],
        4 => [
            0 => ['activo' => 'bg-red-100 border-red-700 text-red-900'],
            1 => ['activo' => 'bg-orange-100 border-orange-700 text-orange-900'],
            2 => ['activo' => 'bg-amber-100 border-amber-700 text-amber-900'],
            3 => ['activo' => 'bg-green-100 border-green-700 text-green-900'],
        ],
        5 => [
            0 => ['activo' => 'bg-red-100 border-red-700 text-red-900'],
            1 => ['activo' => 'bg-orange-100 border-orange-700 text-orange-900'],
            2 => ['activo' => 'bg-amber-100 border-amber-700 text-amber-900'],
            3 => ['activo' => 'bg-lime-100 border-lime-700 text-lime-900'],
            4 => ['activo' => 'bg-green-100 border-green-700 text-green-900'],
        ],
        6 => [
            0 => ['activo' => 'bg-red-100 border-red-700 text-red-900'],
            1 => ['activo' => 'bg-orange-100 border-orange-700 text-orange-900'],
            2 => ['activo' => 'bg-amber-100 border-amber-700 text-amber-900'],
            3 => ['activo' => 'bg-yellow-100 border-yellow-700 text-yellow-900'],
            4 => ['activo' => 'bg-lime-100 border-lime-700 text-lime-900'],
            5 => ['activo' => 'bg-green-100 border-green-700 text-green-900'],
        ],
    ];

    $niveles = $criterio['niveles'];
    ksort($niveles);

    $neutro  = ['activo' => 'bg-indigo-100 border-indigo-700 text-indigo-900'];
    $estilos = $paleta === 'neutra'
        ? array_fill(0, count($niveles), $neutro)
        : ($paletas[count($niveles)] ?? $paletas[3]);

    // En fila -pregunta a la izquierda, respuestas a la derecha- solo si las
    // etiquetas caben en columnas estrechas; si no, debajo y a todo el ancho.
    $largas = collect($niveles)->contains(fn($etiqueta) => mb_strlen($etiqueta) > 20);
    $enFila = count($niveles) <= 4 && ! $largas;

    // Con cinco o seis niveles, media página solo da para palabras cortas. Si no
    // caben, el criterio ocupa las dos columnas.
    $palabra  = collect($niveles)->flatMap(fn($etiqueta) => explode(' ', $etiqueta))->max(fn($p) => mb_strlen($p));
    $enPareja = ! $largas && (count($niveles) <= 4 || $palabra <= (count($niveles) === 5 ? 10 : 9));
    $apilado  = $enPareja && count($niveles) > 4;

    // El ancho es fijo por número de niveles para que las columnas coincidan
    // de un criterio a otro.
    $rejilla = match (true) {
        $enFila && count($niveles) === 4 => 'grid-cols-2 sm:grid-cols-4',
        $enFila                          => 'grid-cols-3',
        count($niveles) <= 4             => 'grid-cols-1 md:grid-cols-3',
        count($niveles) === 5            => 'grid-cols-2 sm:grid-cols-3 xl:grid-cols-5',
        default                          => 'grid-cols-2 sm:grid-cols-3 xl:grid-cols-6',
    };

    $descripciones = $criterio['descripciones'] ?? null;
    $detalle       = $criterio['detalle'] ?? null;
    $plegado       = $detalle && ($criterio['plegado'] ?? mb_strlen($detalle) > 190);

    // Qué frase se lee: la del botón bajo el ratón, si no la del que tiene el
    // foco, y si no la del marcado. Ratón y foco van en variables distintas
    // para que sacar el ratón no borre lo que señala el teclado.
    $visible = "(mirado ?? enfocado ?? valores['{$campo}'])";

    // Si ya está bloqueado por rol/estado, el radio ya sale disabled por
    // @disabled($bloqueado) más abajo y no hace falta nada reactivo: no hay
    // ningún toggle de activo/inactivo visible en modo lectura con el que
    // pueda entrar en conflicto.
    $bindDisabled = ($activoExpr && ! $bloqueado) ? "!({$activoExpr})" : null;
@endphp

<div class="py-4 {{ $enPareja ? '' : 'xl:col-span-2' }}" role="radiogroup" aria-labelledby="criterio-{{ $campo }}">
    <div @if($descripciones) x-data="{ mirado: null, enfocado: null }" @endif class="relative {{ $enFila ? 'md:grid md:grid-cols-[minmax(0,1fr)_26rem] lg:grid-cols-[minmax(0,1fr)_21rem] md:gap-x-6 md:items-center xl:items-stretch' : '' }} {{ $enPareja ? 'xl:flex xl:flex-col xl:h-full' : '' }}">
        <div class="pr-9 {{ $enFila ? 'md:pr-0 xl:pr-9' : '' }} {{ $activoExpr ? 'pl-12 md:pl-0 xl:pl-12' : '' }}">
            @if($plegado)
                <details>
                    <summary class="flex flex-wrap items-baseline gap-x-3 list-none [&::-webkit-details-marker]:hidden cursor-pointer rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600">
                        <span id="criterio-{{ $campo }}" class="text-base text-gray-900 leading-snug">{{ $criterio['nombre'] }}</span>
                        <span class="text-sm text-indigo-700 hover:underline">{{ isset($criterio['plegado']) ? 'Más detalle' : 'Qué significa' }}</span>
                    </summary>
                    <p class="mt-1.5 text-sm text-gray-600 max-w-prose">{{ $detalle }}</p>
                </details>
            @else
                <p id="criterio-{{ $campo }}" class="text-base text-gray-900 leading-snug">{{ $criterio['nombre'] }}</p>
                @if($detalle)<p class="mt-0.5 text-sm text-gray-600">{{ $detalle }}</p>@endif
            @endif
        </div>

        <div class="flex items-center gap-1 {{ $enFila ? 'mt-3 md:mt-0' . ($descripciones ? ' md:row-span-2' : '') : 'mt-3' }} {{ $enPareja ? 'xl:mt-auto xl:pt-3' : '' }}">
            <div class="grid flex-1 min-w-0 gap-1 p-1 rounded-lg bg-gray-100 {{ $rejilla }}">
                @foreach($niveles as $valor => $etiqueta)
                    @php $e = $estilos[$loop->index]; @endphp

                    <label class="flex items-center justify-center min-h-10 rounded-md border px-0.5 {{ $apilado ? 'xl:px-0' : 'xl:px-1.5' }} py-1.5 text-center text-[13px] sm:text-sm leading-tight transition-colors {{ $bloqueado ? 'cursor-not-allowed' : 'cursor-pointer' }} has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-1 has-[:focus-visible]:outline-indigo-600"
                           :class="valores['{{ $campo }}'] === {{ $valor }}
                               ? 'shadow-sm {{ $e['activo'] }}'
                               : 'border-transparent text-gray-700{{ $bloqueado ? '' : ' hover:bg-white hover:border-gray-300' }}'"
                           @if($descripciones)
                               x-on:mouseenter="mirado = {{ $valor }}"
                               x-on:mouseleave="mirado = null"
                               x-on:focusin="enfocado = {{ $valor }}"
                               x-on:focusout="enfocado = null"
                           @endif>
                        <input type="radio"
                               name="{{ $campo }}"
                               value="{{ $valor }}"
                               x-model.number="valores['{{ $campo }}']"
                               @disabled($bloqueado)
                               @if($descripciones) aria-describedby="nivel-{{ $campo }}-{{ $valor }}" @endif
                               @if($bindDisabled) x-bind:disabled="{{ $bindDisabled }}" @endif
                               class="sr-only">

                        <span class="min-w-0"><span class="mr-1 tabular-nums {{ $apilado ? 'xl:block xl:mr-0' : '' }}">{{ $valor }}</span> {{ $etiqueta }}</span>
                    </label>
                @endforeach
            </div>

            {{-- Un grupo de radios no se puede desmarcar por sí solo. Con
                 `invisible` y no x-show: su hueco está siempre, y al contestar
                 no se estrechan las respuestas. Si van debajo de la pregunta,
                 se coloca arriba a la derecha para dejarles todo el ancho. --}}
            @unless($bloqueado)
                <button type="button"
                        :class="{ 'invisible': valores['{{ $campo }}'] === null }"
                        @click="valores['{{ $campo }}'] = null; $dispatch('formulario-cambiado')"
                        @if($bindDisabled) x-bind:disabled="{{ $bindDisabled }}" @endif
                        title="Borrar respuesta"
                        class="absolute -top-1 right-0 {{ $enFila ? 'md:static xl:absolute' : '' }} shrink-0 w-8 h-8 inline-flex items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600">
                    <x-icono nombre="cerrar" class="w-4 h-4" />
                    <span class="sr-only">Borrar respuesta</span>
                </button>
            @endunless
        </div>

        @if($descripciones)
            {{-- Bajo la pregunta y no a todo el ancho: ocupa el hueco que ya
                 deja al lado la fila de respuestas. --}}
            <div class="grid mt-2 md:mt-1 text-sm leading-relaxed {{ $enFila ? 'md:self-start' : '' }}" data-descripciones="{{ $campo }}">
                @foreach($niveles as $valor => $etiqueta)
                    <p id="nivel-{{ $campo }}-{{ $valor }}"
                       class="[grid-area:1/1] text-gray-700 invisible"
                       :class="{ 'invisible': {{ $visible }} !== {{ $valor }} }">
                        {{ $descripciones[$valor] }}
                    </p>
                @endforeach
            </div>
        @endif
    </div>

    @error($campo)
        <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
    @enderror
</div>
