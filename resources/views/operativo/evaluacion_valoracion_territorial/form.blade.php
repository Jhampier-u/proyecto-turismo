<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="valoracion_territorial" actual="Formulario" />
        <x-cabecera-matriz clave="valoracion_territorial" :zona="$zona" apartado="Formulario" :evaluacion="$evaluacion" />
        <x-pestanas-matriz clave="valoracion_territorial" :zona="$zona" activa="formulario" />
    </x-slot>

    <div class="py-6">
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
            <x-validacion :zona="$zona" clave="valoracion_territorial" />

            <form method="POST" action="{{ route('operativo.evaluacion_valoracion_territorial.update', $zona->id) }}" id="form-valoracion-territorial">
                @csrf
                <x-aviso-cambios :partida="$evaluacion->attributesToArray()" />

                @php
                    $inicial = fn($grupo) => \App\Servicios\RespuestasIniciales::de($evaluacion, array_keys($grupo));
                @endphp

                <x-seccion-formulario id="rtt" numero="1"
                         x-data="{
                            // @js() no se compila dentro de un atributo de
                            // <x-componente> -la etiqueta se procesa antes que
                            // las @directivas, así que queda literal-; Js::from()
                            // es lo mismo que usa @js() por debajo.
                            valores: {{ Illuminate\Support\Js::from($inicial($ct)) }},
                            get respondidos() {
                                return Object.values(this.valores).filter(v => v !== null).length;
                            },
                         }">
                    <x-slot:titulo><h3 aria-label="Contenido Territorial (CT)" class="text-lg font-semibold text-gray-900">Contenido Territorial (CT) <x-ayuda termino="CT" /></h3></x-slot>
                    <x-slot:cifras>
                        <span><span x-text="respondidos" class="text-gray-900"></span> de {{ count($ct) }} respondidos</span>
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
                            get respondidos() {
                                return Object.values(this.valores).filter(v => v !== null).length;
                            },
                         }">
                    <x-slot:titulo><h3 aria-label="Ubicación y Conectividad (UC)" class="text-lg font-semibold text-gray-900">Ubicación y Conectividad (UC) <x-ayuda termino="UC" /></h3></x-slot>
                    <x-slot:cifras>
                        <span><span x-text="respondidos" class="text-gray-900"></span> de {{ count($uc) }} respondidos</span>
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
