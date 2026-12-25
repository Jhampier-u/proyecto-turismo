@php
    $claseCampo = 'w-full border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100';
    $repintado  = session()->hasOldInput();
@endphp

@foreach($instrumento->secciones() as $clave => $seccion)
    {{-- Rechazada la validación manda lo enviado, como en RespuestasIniciales. --}}
    @php $datos = $repintado ? (array) old($clave, []) : ($evaluacion->respuestas[$clave] ?? []); @endphp

    <section id="{{ $clave }}" class="border-l-4 border-indigo-300 bg-gray-50 p-5 rounded mb-6 scroll-mt-4">
        <h3 class="font-bold text-lg text-gray-900">{{ $seccion['titulo'] }}</h3>
        @isset($seccion['ayuda'])<p class="text-sm text-gray-600 max-w-prose">{{ $seccion['ayuda'] }}</p>@endisset

        @isset($seccion['glosario'])
            <details class="mt-3 text-sm">
                <summary class="cursor-pointer font-medium text-indigo-700">Qué es cada descriptor</summary>
                <dl class="mt-2 grid sm:grid-cols-2 gap-x-6 gap-y-3">
                    @foreach($seccion['glosario'] as $termino)
                        <div><dt class="font-semibold text-gray-900">{{ $termino['nombre'] }}</dt><dd class="text-gray-600">{{ $termino['texto'] }}</dd></div>
                    @endforeach
                </dl>
            </details>
        @endisset

        @if($seccion['tipo'] === 'campos')
            <div class="mt-4 grid sm:grid-cols-2 gap-5">
                @foreach($seccion['campos'] as $nombre => $campo)
                    @include('operativo.producto.campo', [
                        'id'        => "{$clave}-{$nombre}",
                        'enviado'   => "{$clave}[{$nombre}]",
                        'error'     => $errors->first("{$clave}.{$nombre}"),
                        'valor'     => $datos[$nombre] ?? null,
                    ])
                @endforeach
            </div>
        @elseif($seccion['tipo'] === 'tabla')
            @php
                $vacia = array_map(fn($campo) => $campo['tipo'] === 'casillas' ? [] : '', $seccion['campos']);
                $filas = [];
                foreach (array_values($datos) as $i => $fila) {
                    $filas[$i] = array_map(fn($v) => $v ?? '', array_intersect_key((array) $fila, $vacia)) + $vacia;
                    foreach (array_keys($vacia) as $nombre) {
                        if ($errors->has("{$clave}.{$i}.{$nombre}")) {
                            $filas[$i]['_errores'][$nombre] = $errors->first("{$clave}.{$i}.{$nombre}");
                        }
                    }
                }
            @endphp
            <div class="mt-4" x-data="filasRepetibles(@js($filas), @js($vacia), {{ $seccion['maximo'] }})">
                @error($clave)<p class="text-sm text-red-600 mb-3 font-medium">{{ $message }}</p>@enderror

                <template x-for="(fila, i) in filas" :key="fila._id">
                    <fieldset data-fila class="bg-white border border-gray-200 rounded-lg p-4 mb-4">
                        <legend class="sr-only" x-text="'{{ $seccion['fila'] }} ' + (i + 1)"></legend>
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <p class="font-semibold text-gray-900" aria-hidden="true" x-text="'{{ $seccion['fila'] }} ' + (i + 1)"></p>
                            @unless($bloqueado)
                                <button type="button" @click="quitar(fila._id)" :aria-label="'Quitar {{ mb_strtolower($seccion['fila']) }} ' + (i + 1)"
                                        class="text-sm font-medium text-red-700 underline hover:text-red-900">Quitar</button>
                            @endunless
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            @foreach($seccion['campos'] as $nombre => $campo)
                                <div class="{{ $campo['tipo'] === 'parrafo' ? 'sm:col-span-2' : '' }}">
                                    <label :for="'{{ $clave }}-' + fila._id + '-{{ $nombre }}'" class="block text-sm font-medium text-gray-700">
                                        {{ $campo['etiqueta'] }}@if($campo['opcional'] ?? false) <span class="font-normal text-gray-500">(opcional)</span>@endif
                                    </label>
                                    @if($campo['ayuda'] ?? null)<p class="text-sm text-gray-500">{{ $campo['ayuda'] }}</p>@endif
                                    @php
                                        $ligado = ':id="\'' . $clave . '-\' + fila._id + \'-' . $nombre . '\'" :name="`' . $clave . '[${i}][' . $nombre . ']`" x-model="fila.' . $nombre . '"';
                                    @endphp
                                    @if($campo['tipo'] === 'opcion')
                                        <select {!! $ligado !!} @disabled($bloqueado) class="mt-1 {{ $claseCampo }}">
                                            <option value="">Elige una opción</option>
                                            @foreach($campo['opciones'] as $valor => $texto)<option value="{{ $valor }}">{{ $texto }}</option>@endforeach
                                        </select>
                                    @elseif($campo['tipo'] === 'parrafo')
                                        <textarea {!! $ligado !!} rows="2" maxlength="5000" @disabled($bloqueado) class="mt-1 {{ $claseCampo }}"></textarea>
                                    @elseif($campo['tipo'] === 'numero')
                                        <input type="number" step="any" min="{{ $campo['min'] ?? 0 }}" {!! $ligado !!} @disabled($bloqueado) class="mt-1 {{ $claseCampo }}">
                                    @else
                                        <input type="text" maxlength="255" {!! $ligado !!} @disabled($bloqueado) class="mt-1 {{ $claseCampo }}">
                                    @endif
                                    <p x-show="fila._errores.{{ $nombre }}" x-text="fila._errores.{{ $nombre }}" class="text-sm text-red-600 mt-1 font-medium"></p>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                </template>

                @unless($bloqueado)
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" x-ref="anadir" @click="anadir()" x-bind:disabled="filas.length >= maximo"
                                class="px-4 py-2 rounded-lg border border-dashed border-gray-400 text-sm font-semibold text-gray-700 hover:bg-white disabled:opacity-50 disabled:cursor-not-allowed">
                            + Añadir {{ mb_strtolower($seccion['fila']) }}
                        </button>
                        <span class="text-sm text-gray-500"><span x-text="filas.length"></span> de {{ $seccion['maximo'] }} como máximo</span>
                    </div>
                @endunless
            </div>
        @else
            {{-- En la celda no cabe el mensaje. Primero lo escrito que no vale; lo que falta ya se ve vacío. --}}
            @php
                $fallos = collect($errors->get("{$clave}.*"))->map(fn($mensajes) => $mensajes[0])
                    ->sortBy(fn($mensaje, $ruta) => blank(data_get($datos, \Illuminate\Support\Str::after($ruta, '.'))));
            @endphp
            @if($fallos->isNotEmpty())
                <ul class="mt-3 text-sm text-red-600 font-medium">
                    @foreach($fallos->take(5) as $mensaje)<li>{{ $mensaje }}</li>@endforeach
                    @if($fallos->count() > 5)<li>Y {{ $fallos->count() - 5 }} más, señaladas en la tabla.</li>@endif
                </ul>
            @endif
            <x-tabla-desplazable class="mt-4">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr>
                            <th class="pr-3 py-2 text-left font-medium text-gray-600">Mes</th>
                            @foreach($seccion['columnas'] as $columna)<th scope="col" class="px-2 py-2 text-left font-medium text-gray-600">{{ $columna }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($seccion['filas'] as $f => $fila)
                            <tr>
                                <th scope="row" class="pr-3 py-1 text-left font-medium text-gray-700">{{ $fila }}</th>
                                @foreach($seccion['columnas'] as $c => $columna)
                                    @php $falla = $errors->has("{$clave}.{$f}.{$c}"); @endphp
                                    <td class="px-2 py-1">
                                        <input type="number" step="any" min="0" name="{{ $clave }}[{{ $f }}][{{ $c }}]" value="{{ $datos[$f][$c] ?? '' }}"
                                               aria-label="{{ $fila }}, {{ $columna }}" @if($falla) aria-invalid="true" @endif @disabled($bloqueado)
                                               class="w-28 rounded-lg shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 {{ $falla ? 'border-red-500 bg-red-50' : 'border-gray-300' }}">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-tabla-desplazable>
        @endif
    </section>
@endforeach
