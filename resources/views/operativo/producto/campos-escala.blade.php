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
        @php
            $definicion = $categoria['descripcion'] ?? null;
        @endphp
        <x-seccion-formulario columnas id="{{ $clave }}" :numero="$loop->iteration" :titulo="$categoria['nombre']"
                 :definicion="$definicion && strcasecmp($definicion, $categoria['nombre']) !== 0 ? $definicion : null"
                 x-data="{
                     valores: {{ Illuminate\Support\Js::from(\App\Servicios\RespuestasIniciales::de($guardadas, array_keys($categoria['items']))) }},
                     get respondidos() {
                         return Object.values(this.valores).filter(v => v !== null).length;
                     },
                 }">
            <x-slot:cifras>
                <span><span x-text="respondidos" class="text-gray-900"></span> de {{ count($categoria['items']) }} respondidos</span>
            </x-slot>

            @foreach($categoria['items'] as $campo => $item)
                {{-- Sin título, el texto es la pregunta: solo se pliega lo que la explica después
                     del primer punto. Dos preguntas seguidas («¿…? ¿…?») se ven enteras. --}}
                @php
                    $partido = ! isset($item['titulo']) && preg_match('/^([^.?]{40,}\.)\s+(\p{Lu}.+)$/us', $item['texto'], $frases);
                    $nombre  = $item['titulo'] ?? ($partido ? $frases[1] : $item['texto']);
                    $detalle = isset($item['titulo']) ? $item['texto'] : ($partido ? $frases[2] : null);
                @endphp
                <x-criterio-pildoras
                    :campo="$campo"
                    :criterio="['nombre' => $nombre, 'detalle' => $detalle, 'niveles' => $instrumento->niveles] + ($partido ? ['plegado' => true] : [])"
                    :paleta="$instrumento->neutra ? 'neutra' : 'valoracion'"
                    :bloqueado="$bloqueado" />
            @endforeach
        </x-seccion-formulario>
    @endforeach
@endforeach
