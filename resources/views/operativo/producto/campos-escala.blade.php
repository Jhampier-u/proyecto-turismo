@php
    // RespuestasIniciales lee atributos; aquí las respuestas son un array.
    $guardadas = (new \App\Models\EvaluacionProducto)->forceFill(
        $evaluacion->respuestas + array_fill_keys(array_keys($instrumento->items()), null)
    );
@endphp

@foreach($instrumento->partes as $parte)
    @if(count($instrumento->partes) > 1)
        <h3 class="text-xl font-semibold text-gray-900 mb-4 {{ $loop->first ? '' : 'mt-10' }}">{{ $parte['nombre'] }}</h3>
    @endif

    @foreach($parte['categorias'] as $clave => $categoria)
        <section id="{{ $clave }}" class="border-l-4 border-indigo-300 bg-gray-50 p-5 rounded mb-6 scroll-mt-4"
                 x-data="{
                     valores: @js(\App\Servicios\RespuestasIniciales::de($guardadas, array_keys($categoria['items']))),
                     get media() {
                         const v = Object.values(this.valores);
                         return v.some(x => x === null) ? null : v.reduce((t, x) => t + x, 0) / v.length;
                     },
                     get respondidos() {
                         return Object.values(this.valores).filter(v => v !== null).length;
                     },
                 }">
            <div class="flex flex-wrap justify-between items-baseline gap-x-4 gap-y-1 mb-2 border-b border-gray-200 pb-2">
                <h4 class="font-bold text-lg text-gray-900">{{ $categoria['nombre'] }}</h4>
                <p class="flex flex-wrap items-baseline gap-x-4 text-sm text-gray-600">
                    <span><span x-text="respondidos" class="font-semibold text-gray-700"></span> de {{ count($categoria['items']) }} respondidos</span>
                    <span>Media <span class="font-semibold text-gray-900" x-text="media === null ? '—' : media.toFixed(2)"></span> / {{ $instrumento->maximo() }}</span>
                    {{-- Con todas las categorías iguales, el peso no dice nada. --}}
                    @if(count(array_unique(array_map(fn($c) => round($c['peso'], 4), $parte['categorias']))) > 1)
                        <span>Peso {{ round($categoria['peso'] * 100, 1) }} %</span>
                    @endif
                </p>
            </div>

            @if(($categoria['descripcion'] ?? null) && strcasecmp($categoria['descripcion'], $categoria['nombre']) !== 0)
                <p class="text-sm text-gray-600 max-w-prose">{{ $categoria['descripcion'] }}</p>
            @endif

            @foreach($categoria['items'] as $campo => $item)
                <x-criterio-pildoras
                    :campo="$campo"
                    :criterio="['nombre' => $item['titulo'] ?? $item['texto'], 'detalle' => isset($item['titulo']) ? $item['texto'] : null, 'niveles' => $instrumento->niveles]"
                    :paleta="$instrumento->neutra ? 'neutra' : 'valoracion'"
                    :bloqueado="$bloqueado" />
            @endforeach
        </section>
    @endforeach
@endforeach
