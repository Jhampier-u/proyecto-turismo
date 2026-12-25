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
        {{-- Con todas las categorías iguales, el peso no dice nada. --}}
        @php
            $pesan = count(array_unique(array_map(fn($c) => round($c['peso'], 4), $parte['categorias']))) > 1;
            $ayuda = $categoria['descripcion'] ?? null;
        @endphp
        <x-seccion-formulario id="{{ $clave }}" :numero="$loop->iteration" :titulo="$categoria['nombre']"
                 :ayuda="$ayuda && strcasecmp($ayuda, $categoria['nombre']) !== 0 ? $ayuda : null"
                 :nota="$pesan ? 'Peso ' . round($categoria['peso'] * 100, 1) . ' %' : null"
                 x-data="{
                     valores: {{ Illuminate\Support\Js::from(\App\Servicios\RespuestasIniciales::de($guardadas, array_keys($categoria['items']))) }},
                     get media() {
                         const v = Object.values(this.valores);
                         return v.some(x => x === null) ? null : v.reduce((t, x) => t + x, 0) / v.length;
                     },
                     get respondidos() {
                         return Object.values(this.valores).filter(v => v !== null).length;
                     },
                 }">
            <x-slot:cifras>
                <span><span x-text="respondidos" class="font-semibold text-gray-900"></span> de {{ count($categoria['items']) }} respondidos</span>
                <span>Media <span class="font-semibold text-gray-900" x-text="media === null ? '—' : media.toFixed(2)"></span> / {{ $instrumento->maximo() }}</span>
            </x-slot>

            @foreach($categoria['items'] as $campo => $item)
                <x-criterio-pildoras
                    :campo="$campo"
                    :criterio="['nombre' => $item['titulo'] ?? $item['texto'], 'detalle' => isset($item['titulo']) ? $item['texto'] : null, 'niveles' => $instrumento->niveles]"
                    :paleta="$instrumento->neutra ? 'neutra' : 'valoracion'"
                    :bloqueado="$bloqueado" />
            @endforeach
        </x-seccion-formulario>
    @endforeach
@endforeach
