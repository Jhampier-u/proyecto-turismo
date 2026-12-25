<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="irritacion" actual="Formulario" />
        <x-cabecera-matriz clave="irritacion" :zona="$zona" apartado="Formulario" />
        <x-franja-matriz :evaluacion="$evaluacion" />
        <x-pestanas-matriz clave="irritacion" :zona="$zona" activa="formulario" />
    </x-slot>

    <div class="py-6 sm:py-8">
            @php
                $esJefe         = auth()->user()->esJefe();
                $estaConfirmado = $evaluacion->estado === 'confirmado';
                // Un solo motivo de bloqueo desde que el admin edita: la
                // matriz está validada y tú no eres quien la valida.
                $bloqueado      = $estaConfirmado && ! $esJefe;

                // El índice de la barra lateral: un bloque de Irritación es
                // 'clave' => ['titulo','subtitulo','campos' => [nombre, ...]]
                // -'campos' ya es la lista plana, sin array_keys()-.
                $indiceBloques = collect($bloques)->map(fn($bloque, $clave) => [
                    'ancla'       => $clave,
                    'etiqueta'    => $bloque['titulo'],
                    'respondidos' => \App\Servicios\EstadoZona::criteriosRespondidosDe($evaluacion, $bloque['campos']),
                    'total'       => count($bloque['campos']),
                ])->values()->all();
            @endphp

            <div class="lg:grid lg:grid-cols-[1fr_256px] lg:gap-6 lg:items-start">
            <div class="lg:min-w-0">
            <x-flash-exito />

            {{-- La escala es inversa: hay que decirlo aquí y no solo en los
                 botones, porque quien viene de rellenar Paisaje trae la
                 escala al revés en la cabeza y puntuaría los doce atributos
                 invertidos si solo se fiara de la memoria. --}}
            <div class="mb-6 bg-indigo-50 border border-indigo-200 text-indigo-800 p-4 text-sm rounded-xl">
                <p class="font-bold mb-1">Escala inversa: cuanto más alto, peor</p>
                <p class="mb-3">
                    0 es el mejor resultado posible y 10 la irritación crítica. Sin pesos: cada
                    bloque promedia por igual sus seis atributos.
                </p>
                {{-- Los tres tramos y su rango viven en el instrumento
                     (Irritacion::TRAMOS) y llegan aquí como $tramos, ya
                     resueltos por el controlador: son los mismos que
                     clasifican la tabla de resultados, y duplicarlos dejaría
                     dos sitios que corregir el día que el instrumento cambie
                     uno. El color es aparte, en
                     <x-insignia-clasificacion-irritacion>. --}}
                <div class="flex flex-wrap gap-2">
                    @foreach($tramos as $clasificacion => $tramo)
                        <x-insignia-clasificacion-irritacion :valor="$clasificacion">{{ $tramo['rango'] }}: {{ $clasificacion }}</x-insignia-clasificacion-irritacion>
                    @endforeach
                </div>
            </div>

            <form method="POST" action="{{ route('operativo.evaluacion_irritacion.update', $zona->id) }}" id="form-irritacion">
                @csrf
                <x-aviso-cambios />

                {{-- Un solo bucle sobre $bloques (Irritacion::BLOQUES, que pasa
                     el controlador) para las dos secciones: antes cada una se
                     desenrollaba a mano y un bloque nuevo —o un título
                     corregido— había que tocarlo dos veces sin que nada
                     avisara si se olvidaba una. --}}
                @foreach($bloques as $clave => $bloque)
                    <x-seccion-formulario id="{{ $clave }}" :numero="$loop->iteration" :titulo="$bloque['titulo']" :ayuda="$bloque['subtitulo']"
                               x-data="{ valores: {{ Illuminate\Support\Js::from(\App\Servicios\RespuestasIniciales::de($evaluacion, $bloque['campos'])) }} }">
                        @foreach($bloque['campos'] as $campo)
                            <x-escala-irritacion :campo="$campo" :etiqueta="$etiquetas[$campo]" :bloqueado="$bloqueado" />
                        @endforeach
                    </x-seccion-formulario>
                @endforeach

                <x-acciones-formulario :bloqueado="$bloqueado" :validada="$estaConfirmado" />
            </form>

            </div>{{-- /lg:min-w-0 --}}

            <x-barra-lateral-formulario clave="irritacion" :zona="$zona" :secciones="$indiceBloques" :bloqueado="$bloqueado" formulario="form-irritacion" />

            </div>{{-- /lg:grid --}}
    </div>
</x-app-layout>
