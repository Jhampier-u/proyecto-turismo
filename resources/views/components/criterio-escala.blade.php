@props(['campo', 'criterio', 'bloqueado' => false])

{{--
    Tres tarjetas seleccionables, cada una con la descripción textual de su
    nivel. La descripción es la opción: es lo que permite que dos evaluadores
    distintos puntúen igual, y evita tener que consultar el instrumento aparte.

    El color codifica la escala: rojo el nivel menos favorable, ámbar el
    intermedio, verde el más favorable. Verificado en los 21 criterios de
    Valoración Territorial: el 0 es siempre el peor de los tres.

    El color aparece solo al seleccionar, para que lo elegido destaque en una
    lista de 21 criterios sin convertirla en un semáforo.

    El estado vive en el `x-data` de la sección que envuelve al componente, no
    aquí: así la sección puede sumar su subtotal y contar los respondidos.
--}}

@php
    // Clases completas por nivel. Tailwind purga las que no aparezcan
    // literalmente, así que no pueden construirse por concatenación.
    $estilos = [
        0 => [
            'seleccionado'=> 'bg-red-100 border-red-700',
            'texto'       => 'text-red-900',
        ],
        1 => [
            'seleccionado'=> 'bg-amber-100 border-amber-700',
            'texto'       => 'text-amber-900',
        ],
        2 => [
            'seleccionado'=> 'bg-green-100 border-green-700',
            'texto'       => 'text-green-900',
        ],
    ];
@endphp

<fieldset class="relative py-5">
    {{-- Flotada: la leyenda de un fieldset se monta sobre su borde, y aquí el
         borde es la línea que separa un criterio del siguiente. --}}
    <legend class="float-left w-full mb-3 pr-9">
        <span class="block text-base text-gray-900 leading-snug">
            {{ $criterio['nombre'] }}
        </span>
    </legend>

    <div class="clear-both grid grid-cols-1 md:grid-cols-3 gap-3">
        @foreach($criterio['niveles'] as $nivel => $descripcion)
            @php $e = $estilos[$nivel]; @endphp

            <label class="flex gap-3 border rounded-lg px-4 py-3 text-sm leading-relaxed transition {{ $bloqueado ? 'cursor-not-allowed' : 'cursor-pointer' }} has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-1 has-[:focus-visible]:outline-indigo-600"
                   :class="valores['{{ $campo }}'] === {{ $nivel }}
                       ? '{{ $e['seleccionado'] }} {{ $e['texto'] }}'
                       : 'bg-white border-gray-200 text-gray-700{{ $bloqueado ? '' : ' hover:bg-gray-50 hover:border-gray-300' }}'">
                <input type="radio"
                       name="{{ $campo }}"
                       value="{{ $nivel }}"
                       x-model.number="valores['{{ $campo }}']"
                       @disabled($bloqueado)
                       class="sr-only">

                <span class="font-medium tabular-nums">{{ $nivel }}</span>
                <span>{{ $descripcion }}</span>
            </label>
        @endforeach
    </div>

    {{-- Un grupo de radios no se puede desmarcar por sí solo. Sin este botón,
         «sin responder» sería un estado del que se sale una vez y al que no se
         puede volver: quien marque un nivel por error se queda con él. Al no
         quedar ningún radio marcado el campo no viaja en el POST, y ahí lo
         recoge prepararDatos(), que guarda lo ausente como null. --}}
    @unless($bloqueado)
        <button type="button"
                :class="{ 'invisible': valores['{{ $campo }}'] === null }"
                @click="valores['{{ $campo }}'] = null; $dispatch('formulario-cambiado')"
                title="Borrar respuesta"
                class="absolute top-4 right-0 w-8 h-8 inline-flex items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600">
            <x-icono nombre="cerrar" class="w-4 h-4" />
            <span class="sr-only">Borrar respuesta</span>
        </button>
    @endunless

    @error($campo)
        <p class="text-sm text-red-600 mt-3">{{ $message }}</p>
    @enderror
</fieldset>
