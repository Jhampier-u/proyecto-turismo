@props(['campo', 'etiqueta', 'bloqueado' => false])

{{--
    Los once valores de Irritación (0–10) a la vista, agrupados en sus tres
    tramos. La escala es INVERSA —0 es lo mejor y 10 lo peor—, y por eso el
    nombre del tramo va escrito encima y no solo en el color.

    Es de Irritación y no una escala 0–10 genérica: qué valor es bueno lo dice
    Irritacion::clasificar(), y otra matriz que también vaya de 0 a 10 no tiene
    por qué compartir esa lectura.

    El estado vive en `valores`, en el x-data de la sección que lo envuelve,
    igual que en <x-criterio-pildoras>.
--}}

@php
    // Clases completas: Tailwind purga las que no aparezcan literales.
    $colores = [
        'Bajo'     => ['titulo' => 'text-green-700', 'normal' => 'border-b-green-500' . ($bloqueado ? '' : ' hover:bg-green-50'), 'activo' => 'bg-green-100 border-green-600 text-green-900 ring-2 ring-green-500'],
        'Moderado' => ['titulo' => 'text-amber-700', 'normal' => 'border-b-amber-500' . ($bloqueado ? '' : ' hover:bg-amber-50'), 'activo' => 'bg-amber-100 border-amber-600 text-amber-900 ring-2 ring-amber-500'],
        'Crítico'  => ['titulo' => 'text-red-700',   'normal' => 'border-b-red-500' . ($bloqueado ? '' : ' hover:bg-red-50'), 'activo' => 'bg-red-100 border-red-600 text-red-900 ring-2 ring-red-500'],
    ];

    $clasificacion = collect(range(\App\Matrices\Irritacion::ESCALA_MIN, \App\Matrices\Irritacion::ESCALA_MAX))
        ->mapWithKeys(fn(int $n) => [$n => \App\Matrices\Irritacion::clasificar($n)]);
@endphp

<div class="border-b border-gray-200 py-4 last:border-b-0" role="radiogroup" aria-labelledby="escala-{{ $campo }}">
    <p id="escala-{{ $campo }}" class="text-base font-semibold text-gray-900 mb-2 leading-snug">{{ $etiqueta }}</p>

    <div class="flex flex-wrap gap-x-3 sm:gap-x-4 gap-y-3">
        @foreach($clasificacion->groupBy(fn($tramo) => $tramo, preserveKeys: true) as $tramo => $numeros)
            <div>
                <p class="text-xs font-semibold mb-1 {{ $colores[$tramo]['titulo'] }}" aria-hidden="true">{{ $tramo }}</p>
                <div class="flex gap-0.5 sm:gap-1">
                    @foreach($numeros->keys() as $n)
                        <label class="relative inline-flex items-center justify-center w-9 sm:w-10 h-10 border border-b-4 rounded-lg text-base font-bold transition {{ $bloqueado ? 'cursor-not-allowed' : 'cursor-pointer' }} has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-indigo-600"
                               :class="valores['{{ $campo }}'] === {{ $n }}
                                   ? '{{ $colores[$tramo]['activo'] }}'
                                   : 'bg-white border-gray-200 text-gray-700 {{ $colores[$tramo]['normal'] }}'">
                            <input type="radio"
                                   name="{{ $campo }}"
                                   value="{{ $n }}"
                                   x-model.number="valores['{{ $campo }}']"
                                   aria-label="{{ $n }} — {{ $tramo }}"
                                   @disabled($bloqueado)
                                   class="sr-only">
                            {{ $n }}
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="flex items-center gap-3 mt-2 text-sm min-h-5">
        {{-- Sin responder tiene que distinguirse de un 0 elegido a conciencia:
             aquí el 0 es el mejor resultado posible, no un hueco. --}}
        <span x-show="valores['{{ $campo }}'] === null" class="text-gray-500">Sin responder</span>
        @foreach($clasificacion as $n => $tramo)
            <span x-show="valores['{{ $campo }}'] === {{ $n }}" style="display: none" class="font-semibold {{ $colores[$tramo]['titulo'] }}">{{ $n }} · {{ $tramo }}</span>
        @endforeach

        @unless($bloqueado)
            <button type="button"
                    x-show="valores['{{ $campo }}'] !== null"
                    style="display: none"
                    @click="valores['{{ $campo }}'] = null; $dispatch('formulario-cambiado')"
                    class="text-gray-500 underline hover:text-gray-700">
                Borrar respuesta
            </button>
        @endunless
    </div>

    @error($campo)
        <p class="text-sm text-red-600 mt-2 font-medium">{{ $message }}</p>
    @enderror
</div>
