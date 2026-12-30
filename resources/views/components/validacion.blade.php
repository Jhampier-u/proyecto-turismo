@props(['zona', 'clave' => null, 'evaluacion' => null])

{{-- Pedir, validar o devolver, encima del formulario y de los resultados. Una
     matriz de Producto pasa :evaluacion; las demás, clave. --}}
@php
    $usuario   = auth()->user();
    $matriz    = new \App\Servicios\Matriz($zona, $evaluacion?->matriz ?? $clave, $evaluacion);
    $ultima    = ($evaluacion && ! $evaluacion->exists) || $matriz->validada() ? null : $matriz->solicitudes()->where('estado', '!=', 'retirada')->with(['user', 'resueltaPor'])->latest('id')->first();
    $abierta   = $ultima?->abierta() ? $ultima : null;
    // Una matriz de Producto sin guardar todavía no tiene nada que validar.
    $completa  = ($abierta || $usuario->esEquipo()) && ! ($evaluacion && ! $evaluacion->exists) && ! $matriz->validada() && $matriz->completa();
    $devuelta  = $ultima?->estado === 'devuelta' && $usuario->esEquipo() ? $ultima : null;
    $puedePedir = $usuario->esEquipo() && ! $abierta && $completa;
    $jefe      = $zona->jefe?->name;
    $quien     = $abierta?->user?->name ?? 'El equipo';
    $cambios   = $abierta && $usuario->esJefe() ? $abierta->cambios() : [];
@endphp

@if($abierta || $devuelta || $puedePedir)
    <section aria-label="Validación" x-data="{ abierto: @js($errors->validacion->any()) }"
             class="mb-6 rounded-xl border px-4 sm:px-6 py-4 {{ $devuelta ? 'bg-amber-50 border-amber-200' : 'bg-white border-gray-200' }}">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
            <div class="min-w-0 flex-1 basis-64">
                <p class="text-base text-gray-900">
                    @if($abierta && $usuario->esJefe())
                        {{ $quien }} pide que la valides, {{ $abierta->created_at->diffForHumans() }}.
                        @unless($completa) Ahora le faltan respuestas: no se puede validar. @endunless
                    @elseif($abierta)
                        {{ $abierta->user_id === $usuario->id ? 'Pediste la validación' : "{$quien} pidió la validación" }}{{ $jefe ? " a {$jefe}" : '' }}, {{ $abierta->created_at->diffForHumans() }}.
                    @elseif($devuelta)
                        {{ $devuelta->resueltaPor?->name ?? 'El Jefe de Zona' }} la devolvió, {{ $devuelta->updated_at->diffForHumans() }}.
                    @elseif($jefe)
                        Está completa. Pide a {{ $jefe }} que la valide.
                    @else
                        Está completa, pero la zona todavía no tiene quien la valide.
                    @endif
                </p>
                @if($cambios)
                    <div class="mt-3 max-w-prose rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900">
                        <p>Cambió después de pedirla:</p>
                        <ul class="mt-1 list-disc pl-5 [overflow-wrap:anywhere]">
                            @foreach(array_slice($cambios, 0, 5) as $cambio)<li>{{ $cambio }}</li>@endforeach
                        </ul>
                        @if(count($cambios) > 5)
                            <details class="mt-1">
                                <summary class="cursor-pointer underline">{{ count($cambios) === 6 ? 'Ver 1 cambio más' : 'Ver ' . (count($cambios) - 5) . ' cambios más' }}</summary>
                                <ul class="mt-1 list-disc pl-5 [overflow-wrap:anywhere]">
                                    @foreach(array_slice($cambios, 5) as $cambio)<li>{{ $cambio }}</li>@endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                @endif
                @if($texto = $abierta?->mensaje ?? $devuelta?->comentario)
                    <p class="mt-1 max-w-prose text-base text-gray-700 whitespace-pre-line [overflow-wrap:anywhere]">«{{ $texto }}»</p>
                @endif
            </div>

            <div class="flex flex-wrap gap-3">
                @if($abierta && $usuario->esJefe())
                    <x-boton type="button" variante="secundario" x-on:click="abierto = ! abierto" x-bind:aria-expanded="abierto" aria-controls="validacion-texto">Devolver</x-boton>
                    @if($completa)
                        <form method="POST" action="{{ route('operativo.validacion.validar', [$zona->id, $abierta]) }}"
                              data-confirmar="El equipo ya no podrá editarla. Tú podrás reabrirla guardando un borrador."
                              data-confirmar-titulo="¿Validar esta matriz?"
                              data-confirmar-boton="Validar">
                            @csrf @method('PATCH')
                            <input type="hidden" name="vista" value="{{ \App\Servicios\Contenido::huella(\App\Servicios\Contenido::de($matriz)) }}">
                            <x-boton>Validar</x-boton>
                        </form>
                    @endif
                @elseif($abierta && $abierta->user_id === $usuario->id)
                    <form method="POST" action="{{ route('operativo.validacion.retirar', [$zona->id, $abierta]) }}">
                        @csrf @method('PATCH')
                        <x-boton variante="secundario">Retirar solicitud</x-boton>
                    </form>
                @elseif($puedePedir && $jefe)
                    <x-boton type="button" x-show="! abierto" x-on:click="abierto = true; $nextTick(() => document.getElementById('validacion_mensaje').focus())" aria-controls="validacion-texto">{{ $devuelta ? 'Volver a pedir' : 'Pedir validación' }}</x-boton>
                @endif
            </div>
        </div>

        @if(($abierta && $usuario->esJefe()) || ($puedePedir && $jefe))
            @php
                [$campo, $etiqueta, $boton] = $abierta ? ['comentario', '¿Qué hay que corregir?', 'Devolver matriz'] : ['mensaje', 'Mensaje (opcional)', 'Pedir validación'];
            @endphp
            <form id="validacion-texto" x-show="abierto" x-cloak method="POST" class="mt-4 border-t border-gray-200 pt-4"
                  action="{{ $abierta ? route('operativo.validacion.devolver', [$zona->id, $abierta]) : route('operativo.validacion.pedir', $matriz->parametros()) }}">
                @csrf
                @if($abierta) @method('PATCH') @endif
                <label for="validacion_{{ $campo }}" class="block text-sm text-gray-700 mb-2">{{ $etiqueta }}</label>
                <textarea id="validacion_{{ $campo }}" name="{{ $campo }}" rows="3" maxlength="1000" @if($abierta) required @endif
                          class="w-full border-gray-300 rounded-md shadow-sm text-base focus:ring-indigo-500 focus:border-indigo-500">{{ old($campo) }}</textarea>
                <x-input-error :messages="$errors->validacion->get($campo)" class="mt-2" />
                <div class="mt-3 flex flex-wrap justify-end gap-3">
                    <x-boton type="button" variante="secundario" x-on:click="abierto = false">Cancelar</x-boton>
                    <x-boton>{{ $boton }}</x-boton>
                </div>
            </form>
        @endif
    </section>
@endif
