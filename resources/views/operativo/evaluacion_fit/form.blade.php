<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="fit" actual="Formulario" />
        <x-cabecera-matriz clave="fit" :zona="$zona" apartado="Formulario" />
        <x-franja-matriz :evaluacion="$evaluacion" :niveles="$niveles" />
        <x-pestanas-matriz clave="fit" :zona="$zona" activa="formulario" />
    </x-slot>

    <div class="py-6 sm:py-8">
            @php
                $esJefe = auth()->user()->esJefe();
                $estaConfirmado = $evaluacion->estado === 'confirmado';
                // Un solo motivo de bloqueo desde que el admin edita: la
                // matriz está validada y tú no eres quien la valida.
                $bloqueado = $estaConfirmado && ! $esJefe;

                // El índice de la barra lateral: un bloque de FIT es
                // 'clave' => ['nombre','peso','criterios' => [campo => ...]],
                // así que basta con array_keys(criterios) y el recuento
                // hermano de criteriosRespondidos() para el subconjunto.
                $indiceBloques = collect($bloques)->map(fn($bloque, $clave) => [
                    'ancla'       => $clave,
                    'etiqueta'    => $bloque['nombre'],
                    'respondidos' => \App\Servicios\EstadoZona::criteriosRespondidosDe($evaluacion, array_keys($bloque['criterios'])),
                    'total'       => count($bloque['criterios']),
                ])->values()->all();
            @endphp

            <div class="lg:grid lg:grid-cols-[1fr_256px] lg:gap-6 lg:items-start">
            <div class="lg:min-w-0">
            <x-flash-exito />

            <form method="POST" action="{{ route('operativo.evaluacion_fit.update', $zona->id) }}" id="form-fit">
                @csrf
                <x-aviso-cambios />

                @php
                    $inicial = fn($criterios) => \App\Servicios\RespuestasIniciales::de($evaluacion, array_keys($criterios));
                @endphp

                @foreach($bloques as $clave => $bloque)
                    <x-seccion-formulario id="{{ $clave }}" :numero="$loop->iteration"
                             :titulo="$bloque['nombre'] . ' (' . strtoupper($clave) . ')'"
                             ayuda="Pesa un {{ rtrim(rtrim(number_format($bloque['peso'] * 100, 1), '0'), '.') }}% del resultado final."
                             x-data="{
                                // @js() no se compila dentro de un atributo de
                                // <x-componente> -la etiqueta se procesa antes que
                                // las @directivas, así que queda literal-; Js::from()
                                // es lo mismo que usa @js() por debajo.
                                valores: {{ Illuminate\Support\Js::from($inicial($bloque['criterios'])) }},
                                // Con el bloque a medias no hay media que
                                // enseñar: dividir entre el total daba un
                                // número bajo que se lee como una nota mala
                                // cuando lo único que dice es que falta
                                // rellenar. Mismo criterio que en resultados.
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
                            <span><span x-text="respondidos" class="font-semibold text-gray-900"></span> de {{ count($bloque['criterios']) }} respondidos</span>
                            <span>Media <span class="font-semibold text-gray-900" x-text="promedio === null ? '—' : promedio.toFixed(2)"></span> / 3.00</span>
                        </x-slot>

                        @foreach($bloque['criterios'] as $campo => $criterio)
                            <x-criterio-pildoras :campo="$campo" :criterio="$criterio" :bloqueado="$bloqueado" />
                        @endforeach
                    </x-seccion-formulario>
                @endforeach

                <x-acciones-formulario :bloqueado="$bloqueado" :validada="$estaConfirmado" />
            </form>

            </div>{{-- /lg:min-w-0 --}}

            <x-barra-lateral-formulario clave="fit" :zona="$zona" :secciones="$indiceBloques" :bloqueado="$bloqueado" formulario="form-fit" />

            </div>{{-- /lg:grid --}}
    </div>
</x-app-layout>
