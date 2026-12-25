@props(['termino'])

{{--
    Un «?» que explica una sigla al pulsarlo o enfocarlo. El texto sale de
    App\Matrices\Glosario; un término que no esté allí revienta al pintar.

    Todo son <span> porque vive dentro de <th>, <h3> y <p>. Y el globo
    deshace a mano lo que hereda de una cabecera: mayúsculas, negrita,
    centrado. No lo metas dentro de un <label>: ponlo al lado.
--}}

@php $id = 'ayuda-' . \Illuminate\Support\Str::random(8); @endphp

<span x-data="ayuda" class="inline-block align-middle"
      x-on:keydown.escape="cerrar()"
      x-on:click.outside="cerrar()"
      x-on:scroll.window.capture="alDesplazar()"
      x-on:resize.window="cerrar()">
    <button type="button" x-ref="boton"
            aria-label="Qué es {{ $termino }}" aria-describedby="{{ $id }}"
            x-on:click="abrir()" x-on:focus="abrir()" x-on:blur="cerrar()"
            class="inline-flex items-center justify-center w-5 h-5 rounded-full border border-gray-400 bg-white text-xs font-semibold normal-case text-gray-600 hover:border-indigo-500 hover:text-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">?</button>
    {{-- x-show y x-bind:style en elementos distintos: Alpine reemplaza el
         atributo style entero al enlazarlo y se llevaría el display:none. --}}
    <span x-show="abierta" style="display:none">
        <span id="{{ $id }}" role="tooltip" x-bind:style="estilo"
              class="fixed z-50 rounded-lg bg-gray-900 px-3 py-2 text-left text-sm font-normal not-italic normal-case leading-snug tracking-normal whitespace-normal text-white shadow-lg">{{ \App\Matrices\Glosario::explica($termino) }}</span>
    </span>
</span>
