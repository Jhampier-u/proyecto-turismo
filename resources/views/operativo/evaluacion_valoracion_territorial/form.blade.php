<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="valoracion_territorial" actual="Formulario" />
        <x-cabecera-matriz clave="valoracion_territorial" :zona="$zona" apartado="Formulario" />
        <x-franja-matriz :evaluacion="$evaluacion"
                         :niveles="[0 => 'Desfavorable', 1 => 'Parcial', 2 => 'Favorable']" />
        <x-pestanas-matriz clave="valoracion_territorial" :zona="$zona" activa="formulario" />
    </x-slot>

    <div class="py-6 sm:py-8">
            @php
                $esJefe         = auth()->user()->esJefe();
                $estaConfirmado = $evaluacion->estado === 'confirmado';
                // Un solo motivo de bloqueo desde que el admin edita: la
                // matriz está validada y tú no eres quien la valida.
                $bloqueado      = $estaConfirmado && ! $esJefe;

                // El índice de la barra lateral: CT y UC son mapas planos
                // campo => criterio, sin ningún agrupador -los títulos
                // "CT"/"UC" están escritos a mano aquí, no en la clase-,
                // así que el índice tiene exactamente dos entradas fijas.
                $indiceBloques = [
                    [
                        'ancla'       => 'rtt',
                        'etiqueta'    => 'Contenido Territorial (CT)',
                        'respondidos' => \App\Servicios\EstadoZona::criteriosRespondidosDe($evaluacion, array_keys($ct)),
                        'total'       => count($ct),
                    ],
                    [
                        'ancla'       => 'uc',
                        'etiqueta'    => 'Ubicación y Conectividad (UC)',
                        'respondidos' => \App\Servicios\EstadoZona::criteriosRespondidosDe($evaluacion, array_keys($uc)),
                        'total'       => count($uc),
                    ],
                ];
            @endphp

            <div class="lg:grid lg:grid-cols-[1fr_256px] lg:gap-6 lg:items-start">
            <div class="lg:min-w-0">
            <x-flash-exito />

            <form method="POST" action="{{ route('operativo.evaluacion_valoracion_territorial.update', $zona->id) }}" id="form-valoracion-territorial">
                @csrf
                <x-aviso-cambios />

                @php
                    $inicial = fn($grupo) => \App\Servicios\RespuestasIniciales::de($evaluacion, array_keys($grupo));
                    $pesos = fn($grupo) => collect($grupo)->map(fn($c) => $c['peso']);
                @endphp

                <x-seccion-formulario id="rtt" numero="1"
                         x-data="{
                            // @js() no se compila dentro de un atributo de
                            // <x-componente> -la etiqueta se procesa antes que
                            // las @directivas, así que queda literal-; Js::from()
                            // es lo mismo que usa @js() por debajo.
                            valores: {{ Illuminate\Support\Js::from($inicial($ct)) }},
                            pesos: {{ Illuminate\Support\Js::from($pesos($ct)) }},
                            // Con la dimensión a medias no hay subtotal que
                            // enseñar: contar los huecos como 0 daba una cifra
                            // baja que se lee como el resultado y solo dice que
                            // falta rellenar. Mismo criterio que en resultados.
                            get subtotal() {
                                const entradas = Object.entries(this.valores);
                                return entradas.some(([, v]) => v === null)
                                    ? null
                                    : entradas.reduce((t, [k, v]) => t + v * this.pesos[k], 0);
                            },
                            get respondidos() {
                                return Object.values(this.valores).filter(v => v !== null).length;
                            },
                         }">
                    <x-slot:titulo><h3 aria-label="Contenido Territorial (CT)" class="text-lg font-semibold text-gray-900">Contenido Territorial (CT) <x-ayuda termino="CT" /></h3></x-slot>
                    <x-slot:ayuda>Fuente sugerida: PDOT, PDT, fuentes secundarias y fuentes oficiales
                        públicas. Para elementos culturales y espacios naturales, visitas in
                        situ y documentos públicos.</x-slot>
                    <x-slot:cifras>
                        <span><span x-text="respondidos" class="font-semibold text-gray-900"></span> de {{ count($ct) }} respondidos</span>
                        <span>Subtotal <span class="font-semibold text-gray-900" x-text="subtotal === null ? '—' : subtotal.toFixed(2)"></span> / 2.00</span>
                    </x-slot>

                    @foreach($ct as $campo => $criterio)
                        <x-criterio-escala :campo="$campo" :criterio="$criterio" :bloqueado="$bloqueado" />
                    @endforeach
                </x-seccion-formulario>

                <x-seccion-formulario id="uc" numero="2"
                         x-data="{
                            // @js() no se compila dentro de un atributo de
                            // <x-componente> -la etiqueta se procesa antes que
                            // las @directivas, así que queda literal-; Js::from()
                            // es lo mismo que usa @js() por debajo.
                            valores: {{ Illuminate\Support\Js::from($inicial($uc)) }},
                            pesos: {{ Illuminate\Support\Js::from($pesos($uc)) }},
                            // Con la dimensión a medias no hay subtotal que
                            // enseñar: contar los huecos como 0 daba una cifra
                            // baja que se lee como el resultado y solo dice que
                            // falta rellenar. Mismo criterio que en resultados.
                            get subtotal() {
                                const entradas = Object.entries(this.valores);
                                return entradas.some(([, v]) => v === null)
                                    ? null
                                    : entradas.reduce((t, [k, v]) => t + v * this.pesos[k], 0);
                            },
                            get respondidos() {
                                return Object.values(this.valores).filter(v => v !== null).length;
                            },
                         }">
                    <x-slot:titulo><h3 aria-label="Ubicación y Conectividad (UC)" class="text-lg font-semibold text-gray-900">Ubicación y Conectividad (UC) <x-ayuda termino="UC" /></h3></x-slot>
                    <x-slot:ayuda>Fuente sugerida: PDOT, fuentes de información primaria y secundaria,
                        visitas in situ y documentos oficiales.</x-slot>
                    <x-slot:cifras>
                        <span><span x-text="respondidos" class="font-semibold text-gray-900"></span> de {{ count($uc) }} respondidos</span>
                        <span>Subtotal <span class="font-semibold text-gray-900" x-text="subtotal === null ? '—' : subtotal.toFixed(2)"></span> / 2.00</span>
                    </x-slot>

                    @foreach($uc as $campo => $criterio)
                        <x-criterio-escala :campo="$campo" :criterio="$criterio" :bloqueado="$bloqueado" />
                    @endforeach
                </x-seccion-formulario>

                <x-acciones-formulario :bloqueado="$bloqueado" :validada="$estaConfirmado" />
            </form>

            </div>{{-- /lg:min-w-0 --}}

            <x-barra-lateral-formulario clave="valoracion_territorial" :zona="$zona" :secciones="$indiceBloques" :bloqueado="$bloqueado" formulario="form-valoracion-territorial" />

            </div>{{-- /lg:grid --}}
    </div>
</x-app-layout>
