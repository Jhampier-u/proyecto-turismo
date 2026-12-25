@props(['titulo', 'numero' => null, 'nota' => null, 'ayuda' => null, 'definicion' => null, 'cifras' => null, 'relleno' => false, 'columnas' => false])

{{-- Una categoría de un formulario: número, título y cifras arriba, y dentro los
     criterios separados por líneas. El `x-data` con las respuestas se le pasa
     como atributo. El título puede ser un slot con su propio <h3>, para los que
     llevan <x-ayuda>. :ayuda es cómo rellenarla y se ve siempre; :definicion, qué
     es, y va plegada. :relleno, para contenido que no son filas de criterios. :columnas,
     los criterios de dos en dos en pantallas anchas. --}}
<section {{ $attributes->merge(['class' => 'mb-6 scroll-mt-4 bg-white border border-gray-200/80 rounded-xl shadow-sm']) }}>
    <div class="flex flex-wrap items-start gap-x-4 gap-y-2 px-4 sm:px-6 py-4 sm:py-5 border-b border-gray-200">
        <div class="flex flex-1 basis-64 items-start gap-4 min-w-0">
            @if($numero !== null)
                <span aria-hidden="true" class="shrink-0 w-8 h-8 flex items-center justify-center rounded-lg bg-indigo-50 text-sm font-semibold text-indigo-700">{{ $numero }}</span>
            @endif
            <div class="min-w-0 {{ $numero !== null ? 'pt-0.5' : '' }}">
                @if($titulo instanceof \Illuminate\View\ComponentSlot)
                    {{ $titulo }}
                @else
                    <h3 class="text-lg font-semibold text-gray-900 leading-snug">{{ $titulo }}</h3>
                @endif
                @if($ayuda)<p class="mt-1.5 text-sm text-gray-600 max-w-prose">{{ $ayuda }}</p>@endif
                @if($definicion)
                    <details class="mt-1.5 text-sm">
                        <summary class="cursor-pointer text-indigo-700 hover:underline">Qué significa</summary>
                        <p class="mt-1.5 text-gray-600 max-w-prose">{{ $definicion }}</p>
                    </details>
                @endif
            </div>
        </div>
        @if($cifras || $nota)
            <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1 pt-1 text-sm text-gray-600 tabular-nums">
                {{ $cifras }}
                @if($nota)<span>{{ $nota }}</span>@endif
            </div>
        @endif
    </div>

    <div class="px-4 sm:px-6 {{ match (true) {
        $relleno  => 'py-5',
        $columnas => '-mt-px grid grid-cols-1 xl:grid-cols-2 xl:gap-x-10 [&>*]:border-t [&>*]:border-gray-200',
        default   => 'divide-y divide-gray-200',
    } }}">
        {{ $slot }}
    </div>
</section>
