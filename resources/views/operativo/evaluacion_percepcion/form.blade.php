<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="percepcion" actual="Formulario" />
        <x-cabecera-matriz clave="percepcion" :zona="$zona" apartado="Formulario" />
        <x-franja-matriz :evaluacion="$evaluacion" :niveles="$niveles" />
        <x-pestanas-matriz clave="percepcion" :zona="$zona" activa="formulario" />
    </x-slot>

    <div class="py-6 sm:py-8">
            <div class="lg:grid lg:grid-cols-[1fr_256px] lg:gap-6 lg:items-start">
            <div class="lg:min-w-0">
            <x-flash-exito />

            <form method="POST" action="{{ route('operativo.evaluacion_percepcion.update', $zona->id) }}" id="form-percepcion">
                @csrf
                <x-aviso-cambios />

                @php
                    $esJefe         = auth()->user()->esJefe();
                    $estaConfirmado = $evaluacion->estado === 'confirmado';
                    // Un solo motivo de bloqueo desde que el admin edita: la
                    // matriz está validada y tú no eres quien la valida.
                    $bloqueado      = $estaConfirmado && ! $esJefe;

                    // El índice de la barra lateral: una categoría de
                    // Percepción es 'clave' => ['nombre','peso','items' =>
                    // [campo => etiqueta]] -'items', no 'criterios'-.
                    $indiceBloques = collect($categorias)->map(fn($cat, $codigo) => [
                        'ancla'       => $codigo,
                        'etiqueta'    => $cat['nombre'],
                        'respondidos' => \App\Servicios\EstadoZona::criteriosRespondidosDe($evaluacion, array_keys($cat['items'])),
                        'total'       => count($cat['items']),
                    ])->values()->all();

                    $inicial = fn($items) => \App\Servicios\RespuestasIniciales::de($evaluacion, array_keys($items));
                @endphp

                    {{-- Categorías --}}
                    @foreach($categorias as $codigo => $cat)
                        <x-seccion-formulario id="{{ $codigo }}" :numero="$loop->iteration"
                             :titulo="$codigo . ' — ' . $cat['nombre']"
                             nota="Peso {{ number_format($cat['peso'] * 100, 0) }}%"
                             x-data="{
                                valores: {{ Illuminate\Support\Js::from($inicial($cat['items'])) }},
                                // Con la categoría a medias no hay media que
                                // enseñar: dividir entre el total daba un
                                // número bajo que se lee como una percepción
                                // negativa cuando lo único que dice es que
                                // falta rellenar. Mismo criterio que FIT.
                                get promedio() {
                                    const v = Object.values(this.valores);
                                    return v.some(x => x === null)
                                        ? null
                                        : v.reduce((t, x) => t + x, 0) / v.length;
                                },
                                get respondidos() {
                                    return Object.values(this.valores).filter(v => v !== null).length;
                                },
                             }">
                            <x-slot:cifras>
                                <span><span x-text="respondidos" class="font-semibold text-gray-900"></span> de {{ count($cat['items']) }} respondidos</span>
                                <span>Media <span class="font-semibold text-gray-900" x-text="promedio === null ? '—' : promedio.toFixed(2)"></span> / 3.00</span>
                            </x-slot>

                            @foreach($cat['items'] as $campo => $etiqueta)
                                <x-criterio-pildoras
                                    :campo="$campo"
                                    :criterio="['nombre' => $etiqueta, 'niveles' => $niveles]"
                                    :bloqueado="$bloqueado" />
                            @endforeach
                        </x-seccion-formulario>
                    @endforeach

                    {{-- Acciones de mejora --}}
                    <x-tarjeta class="mb-6">
                        <label for="acciones_mejora" class="block text-sm font-bold text-gray-700 mb-2">
                            Acciones de Mejora Propuestas
                        </label>
                        <textarea name="acciones_mejora" id="acciones_mejora" rows="4"
                                  class="w-full border-gray-300 rounded shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100"
                                  {{ $bloqueado ? 'disabled' : '' }}
                                  placeholder="Describa las acciones sugeridas a partir de la percepción evaluada...">{{ old('acciones_mejora', $evaluacion->acciones_mejora) }}</textarea>
                    </x-tarjeta>

                <x-acciones-formulario :bloqueado="$bloqueado" :validada="$estaConfirmado" />
            </form>

            </div>{{-- /lg:min-w-0 --}}

            <x-barra-lateral-formulario clave="percepcion" :zona="$zona" :secciones="$indiceBloques" :bloqueado="$bloqueado" formulario="form-percepcion" />

            </div>{{-- /lg:grid --}}
    </div>
</x-app-layout>
