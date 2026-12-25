@props(['campo', 'criterio', 'bloqueado' => false, 'activoExpr' => null, 'paleta' => 'valoracion'])

{{--
    Variante compacta de <x-criterio-escala> para criterios cuyas opciones son
    etiquetas de una o dos palabras: una fila por criterio, con las respuestas
    en columnas alineadas. Se separan entre sí con el `divide-y` de quien los
    contiene, no con un borde propio.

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

    'descripciones' y 'fuente' en $criterio son opcionales y aditivos, igual
    que $activoExpr: hoy solo los traen FIT y FET. Las frases van todas en el
    HTML, apiladas en la misma celda de una rejilla y con `invisible` en vez
    de ocultas con x-show: así el hueco mide siempre lo que la más larga, y
    pasar el ratón por los botones no hace saltar los criterios de abajo.

    'detalle' es una frase fija bajo el nombre, sin prefijo: qué mira el criterio.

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
            0 => ['activo' => 'bg-red-50 border-red-300 text-red-900 ring-1 ring-red-300',       'numero' => 'text-red-700'],
            1 => ['activo' => 'bg-amber-50 border-amber-300 text-amber-900 ring-1 ring-amber-300', 'numero' => 'text-amber-700'],
            2 => ['activo' => 'bg-green-50 border-green-300 text-green-900 ring-1 ring-green-300', 'numero' => 'text-green-700'],
        ],
        4 => [
            0 => ['activo' => 'bg-red-50 border-red-300 text-red-900 ring-1 ring-red-300',             'numero' => 'text-red-700'],
            1 => ['activo' => 'bg-orange-50 border-orange-300 text-orange-900 ring-1 ring-orange-300', 'numero' => 'text-orange-700'],
            2 => ['activo' => 'bg-amber-50 border-amber-300 text-amber-900 ring-1 ring-amber-300',     'numero' => 'text-amber-700'],
            3 => ['activo' => 'bg-green-50 border-green-300 text-green-900 ring-1 ring-green-300',     'numero' => 'text-green-700'],
        ],
        5 => [
            0 => ['activo' => 'bg-red-50 border-red-300 text-red-900 ring-1 ring-red-300', 'numero' => 'text-red-700'],
            1 => ['activo' => 'bg-orange-50 border-orange-300 text-orange-900 ring-1 ring-orange-300', 'numero' => 'text-orange-700'],
            2 => ['activo' => 'bg-amber-50 border-amber-300 text-amber-900 ring-1 ring-amber-300', 'numero' => 'text-amber-700'],
            3 => ['activo' => 'bg-lime-50 border-lime-300 text-lime-900 ring-1 ring-lime-300', 'numero' => 'text-lime-700'],
            4 => ['activo' => 'bg-green-50 border-green-300 text-green-900 ring-1 ring-green-300', 'numero' => 'text-green-700'],
        ],
        6 => [
            0 => ['activo' => 'bg-red-50 border-red-300 text-red-900 ring-1 ring-red-300', 'numero' => 'text-red-700'],
            1 => ['activo' => 'bg-orange-50 border-orange-300 text-orange-900 ring-1 ring-orange-300', 'numero' => 'text-orange-700'],
            2 => ['activo' => 'bg-amber-50 border-amber-300 text-amber-900 ring-1 ring-amber-300', 'numero' => 'text-amber-700'],
            3 => ['activo' => 'bg-yellow-50 border-yellow-300 text-yellow-900 ring-1 ring-yellow-300', 'numero' => 'text-yellow-700'],
            4 => ['activo' => 'bg-lime-50 border-lime-300 text-lime-900 ring-1 ring-lime-300', 'numero' => 'text-lime-700'],
            5 => ['activo' => 'bg-green-50 border-green-300 text-green-900 ring-1 ring-green-300', 'numero' => 'text-green-700'],
        ],
    ];

    $niveles = $criterio['niveles'];
    ksort($niveles);

    $neutro  = ['activo' => 'bg-indigo-50 border-indigo-300 text-indigo-900 ring-1 ring-indigo-300', 'numero' => 'text-indigo-700'];
    $estilos = $paleta === 'neutra'
        ? array_fill(0, count($niveles), $neutro)
        : ($paletas[count($niveles)] ?? $paletas[3]);

    // En fila -pregunta a la izquierda, respuestas a la derecha- solo si las
    // etiquetas caben en columnas estrechas; si no, debajo y a todo el ancho.
    $largas = collect($niveles)->contains(fn($etiqueta) => mb_strlen($etiqueta) > 20);
    $enFila = count($niveles) <= 4 && ! $largas;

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
    $fuente        = $criterio['fuente'] ?? null;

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

<div class="py-3" role="radiogroup" aria-labelledby="criterio-{{ $campo }}" @if($descripciones) x-data="{ mirado: null, enfocado: null }" @endif>
    <div class="relative {{ $enFila ? 'md:grid md:grid-cols-[minmax(0,1fr)_26rem] xl:grid-cols-[minmax(0,1fr)_32rem] md:gap-6 md:items-center' : '' }}">
        <div class="pr-9 {{ $enFila ? 'md:pr-0' : '' }} {{ $activoExpr ? 'pl-12 md:pl-0' : '' }}">
            <p id="criterio-{{ $campo }}" class="text-base font-medium text-gray-900 leading-snug">{{ $criterio['nombre'] }}</p>

            @isset($criterio['detalle'])
                <p class="mt-0.5 text-sm text-gray-600 max-w-prose">{{ $criterio['detalle'] }}</p>
            @endisset

            @if($fuente)
                <p class="mt-0.5 text-xs text-gray-500" data-fuente="{{ $campo }}">Fuente: {{ $fuente }}</p>
            @endif
        </div>

        <div class="flex items-center gap-1 {{ $enFila ? 'mt-3 md:mt-0' : 'mt-3' }}">
            <div class="grid flex-1 min-w-0 gap-1 p-1 rounded-lg bg-gray-100 {{ $rejilla }}">
                @foreach($niveles as $valor => $etiqueta)
                    @php $e = $estilos[$loop->index]; @endphp

                    <label class="flex items-center justify-center min-h-10 rounded-md border px-0.5 sm:px-1.5 py-1.5 text-center text-sm leading-tight transition-colors {{ $bloqueado ? 'cursor-not-allowed' : 'cursor-pointer' }} has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-1 has-[:focus-visible]:outline-indigo-600"
                           :class="valores['{{ $campo }}'] === {{ $valor }}
                               ? 'font-semibold shadow-sm {{ $e['activo'] }}'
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

                        <span class="min-w-0"><span class="mr-1 font-semibold tabular-nums">{{ $valor }}</span> {{ $etiqueta }}</span>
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
                        class="absolute -top-1 right-0 {{ $enFila ? 'md:static' : '' }} shrink-0 w-8 h-8 inline-flex items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600">
                    <x-icono nombre="cerrar" class="w-4 h-4" />
                    <span class="sr-only">Borrar respuesta</span>
                </button>
            @endunless
        </div>
    </div>

    @if($descripciones)
        <div class="grid mt-2 text-sm leading-relaxed" data-descripciones="{{ $campo }}">
            <p class="[grid-area:1/1] text-gray-500"
               :class="{ 'invisible': {{ $visible }} !== null }">Elige el nivel que describe el territorio</p>

            @foreach($niveles as $valor => $etiqueta)
                <p id="nivel-{{ $campo }}-{{ $valor }}"
                   class="[grid-area:1/1] text-gray-700 invisible"
                   :class="{ 'invisible': {{ $visible }} !== {{ $valor }} }">
                    <span class="font-semibold">{{ $etiqueta }}.</span> {{ $descripciones[$valor] }}
                </p>
            @endforeach
        </div>
    @endif

    @error($campo)
        <p class="text-sm text-red-600 mt-2 font-medium">{{ $message }}</p>
    @enderror
</div>
