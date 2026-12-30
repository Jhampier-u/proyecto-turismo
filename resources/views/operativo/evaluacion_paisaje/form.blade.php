<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="paisaje" actual="Formulario" />
        <x-cabecera-matriz clave="paisaje" :zona="$zona" apartado="Formulario" :evaluacion="$evaluacion" />
        <x-pestanas-matriz clave="paisaje" :zona="$zona" activa="formulario" />
    </x-slot>

    <div class="py-6">
            @php
                $esJefe         = auth()->user()->esJefe();
                $estaConfirmado = $evaluacion->estado === 'confirmado';
                // Un solo motivo de bloqueo desde que el admin edita: la
                // matriz está validada y tú no eres quien la valida.
                $bloqueado      = $estaConfirmado && ! $esJefe;

                // Cabecera del instrumento, derivada de la propia zona.
                $lugar     = $zona->lugar;
                $provincia = $lugar?->provincia;
                $region    = $provincia?->region;

                // El índice de la barra lateral: una categoría de Paisaje es
                // 'clave' => ['nombre','peso','criterios' => [campo => ...]],
                // igual forma que FIT/FET.
                $indiceBloques = collect($categorias)->map(fn($categoria, $clave) => [
                    'ancla'       => $clave,
                    'etiqueta'    => $categoria['nombre'],
                    'respondidos' => \App\Servicios\EstadoZona::criteriosRespondidosDe($evaluacion, array_keys($categoria['criterios'])),
                    'total'       => count($categoria['criterios']),
                ])->values()->all();
            @endphp

            <div class="lg:grid lg:grid-cols-[1fr_256px] lg:gap-6 lg:items-start">
            <div class="lg:min-w-0">
            <x-flash-exito />
            <x-validacion :zona="$zona" clave="paisaje" />

            <form method="POST" action="{{ route('operativo.evaluacion_paisaje.update', $zona->id) }}" id="form-paisaje">
                @csrf
                <x-aviso-cambios :partida="$evaluacion->attributesToArray()" />

                @foreach($categorias as $clave => $categoria)
                    @php
                        $inicial = \App\Servicios\RespuestasIniciales::de($evaluacion, array_keys($categoria['criterios']));
                    @endphp

                    <x-seccion-formulario columnas id="{{ $clave }}" :numero="$loop->iteration"
                             :titulo="$categoria['nombre'] . ' (' . strtoupper($clave) . ')'"
                             x-data="{
                                // @js() no se compila dentro de un atributo de
                                // <x-componente> -la etiqueta se procesa antes que
                                // las @directivas, así que queda literal-; Js::from()
                                // es lo mismo que usa @js() por debajo.
                                valores: {{ Illuminate\Support\Js::from($inicial) }},
                                get respondidos() {
                                    return Object.values(this.valores).filter(v => v !== null).length;
                                },
                             }">
                        <x-slot:cifras>
                            <span><span x-text="respondidos" class="text-gray-900"></span> de {{ count($categoria['criterios']) }} respondidos</span>
                        </x-slot>

                        @foreach($categoria['criterios'] as $campo => $criterio)
                            <x-criterio-pildoras :campo="$campo" :criterio="$criterio" :bloqueado="$bloqueado" />
                        @endforeach
                    </x-seccion-formulario>
                @endforeach

                <x-acciones-formulario :bloqueado="$bloqueado" :validada="$estaConfirmado" />
            </form>

            </div>{{-- /lg:min-w-0 --}}

            <x-barra-lateral-formulario clave="paisaje" :zona="$zona" :secciones="$indiceBloques" :bloqueado="$bloqueado" formulario="form-paisaje" />

            </div>{{-- /lg:grid --}}
    </div>
</x-app-layout>
