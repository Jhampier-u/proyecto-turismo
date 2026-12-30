@php
    $yo        = auth()->id();
    $mio       = in_array($yo, $inscritos, true);
    $sesiones  = $curso->sesiones->count();
    $marcadas  = array_map('intval', array_filter((array) old('personas', $inscritos), 'is_numeric'));
    // Sus casillas van apagadas y no viajan en la petición.
    $marcadas  = array_values(array_unique([...$marcadas, ...$certificados->keys()->intersect($inscritos)]));
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('formacion.index')" a="Formación" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight [overflow-wrap:anywhere]">{{ $curso->titulo }}</h2>
    </x-slot>

    <div class="py-6 grid gap-6">
        @if(session('success') || session('error'))<div class="-mb-6"><x-flash-exito /></div>@endif

        <x-tarjeta><x-datos-curso :curso="$curso" /></x-tarjeta>

        <div class="grid gap-6 items-start lg:grid-cols-2">
            @if($mio)
                <x-tarjeta>
                    <h3 class="text-lg font-semibold text-gray-900">Tu asistencia</h3>
                    <p class="mt-2 text-base text-gray-700">{{ $asistencias[$yo] ?? 0 }} de {{ $sesiones }} {{ $sesiones === 1 ? 'sesión' : 'sesiones' }}</p>
                    @if($certificado = $certificados->get($yo))
                        <x-boton :href="route('formacion.certificado', $certificado)" class="mt-4">Descargar certificado</x-boton>
                    @endif
                </x-tarjeta>
            @endif

            <x-tarjeta :padding="false" class="px-6 pt-5 pb-2">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Materiales</h3>
                @if($curso->documentos->isEmpty())
                    <p class="pb-3 text-sm text-gray-600">Todavía no hay materiales.</p>
                @else
                    <ul class="divide-y divide-gray-200">
                        @foreach($curso->documentos as $documento)
                            <x-fila-descarga :titulo="$documento->titulo" :detalle="$documento->peso()">
                                <x-boton :href="route('formacion.documento', $documento)" variante="secundario" tamano="compacto" :aria-label="'Descargar ' . $documento->titulo">Descargar</x-boton>
                            </x-fila-descarga>
                        @endforeach
                    </ul>
                @endif
            </x-tarjeta>
        </div>

        @if($personas)
            <x-tarjeta>
                <form method="POST" action="{{ route('formacion.inscribir', $curso) }}" x-data="{ marcadas: @js(array_map('strval', $marcadas)) }">
                    @csrf @method('PUT')
                    <fieldset>
                        <legend class="text-lg font-semibold text-gray-900">Quién va</legend>
                        <p class="mt-1 text-sm text-gray-600" aria-live="polite">
                            <span x-text="marcadas.length">{{ count($marcadas) }}</span>{{ $curso->cupo ? " de {$curso->cupo} plazas" : ' marcadas' }}. Recibirán un aviso al inscribirse.
                        </p>
                        <x-input-error :messages="$errors->get('personas')" class="mt-2" />
                        <div class="mt-3 grid gap-x-6 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach($personas as $persona)
                                @php $certificado = $certificados->get($persona->id); @endphp
                                <div class="flex items-start justify-between gap-3 border-t border-gray-200 py-3">
                                    <label class="flex min-w-0 items-start gap-3 {{ $certificado ? '' : 'cursor-pointer' }}">
                                        <input type="checkbox" name="personas[]" value="{{ $persona->id }}" x-model="marcadas" @disabled($certificado || auth()->user()->soloMira())
                                               class="mt-0.5 h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 disabled:bg-gray-100">
                                        <span class="min-w-0">
                                            <span class="block text-base text-gray-900 [overflow-wrap:anywhere]">{{ $persona->name }}</span>
                                            <span class="block text-sm text-gray-600 [overflow-wrap:anywhere]">{{ $persona->email }}{{ in_array($persona->id, $inscritos, true) && ($asistencias[$persona->id] ?? 0) > 0 ? ", fue a {$asistencias[$persona->id]} de {$sesiones}" : '' }}</span>
                                        </span>
                                    </label>
                                    @if($certificado)
                                        <a href="{{ route('formacion.certificado', $certificado) }}" class="shrink-0 text-sm text-indigo-700 hover:underline" aria-label="Certificado de {{ $persona->name }}">Certificado</a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                    @unless(auth()->user()->soloMira())
                        <div class="mt-5 flex justify-end"><x-boton>Guardar la lista</x-boton></div>
                    @endunless
                </form>
            </x-tarjeta>
        @endif
    </div>
</x-app-layout>
