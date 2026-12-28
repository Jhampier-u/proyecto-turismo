<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="frecuentacion" actual="Resultados" />
        <x-cabecera-matriz clave="frecuentacion" :zona="$zona" apartado="Resultados" :evaluacion="$config" />
        <x-pestanas-matriz clave="frecuentacion" :zona="$zona" activa="resultados" />
    </x-slot>

    {{--
        La condición de la ST es del territorio ENTERO, no de un sitio (ver el
        diseño): se resuelve una sola vez, aquí, antes de pintar ninguna
        tabla. No hay un "no aplica" repetido fila por fila -a diferencia de
        Concentración, donde cada sector tiene su propio Sia y puede estar
        vacío mientras otros no lo están-.
    --}}
    @if(! $completa)
        <x-matriz-sin-resultados
            nombre="Frecuentación turística"
            :zona="$zona"
            ruta-formulario="operativo.frecuentacion.index">
            {{ $motivoSinResultados }}
        </x-matriz-sin-resultados>
    @else
        <div class="py-6">
                <x-flash-exito />
                <x-validacion :zona="$zona" clave="frecuentacion" />

                <x-tarjeta :padding="false" class="overflow-hidden p-4 sm:p-6">

                    <p class="text-sm text-gray-600 mb-4">
                        Superficie Territorial (ST): {{ \App\Matrices\Frecuentacion::dato($config->st) }}
                        <x-ayuda termino="ST" />
                    </p>

                    <div class="grid lg:grid-cols-[2fr_1fr] gap-6 items-start">
                    <x-tabla-desplazable class="min-w-0">
                        <table class="min-w-full text-sm border-collapse border border-gray-200">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="border border-gray-200 p-2 font-medium text-left">Sitio</th>
                                    <th aria-label="DET" class="whitespace-nowrap border border-gray-200 p-2 font-medium">DET <x-ayuda termino="DET" /></th>
                                    <th aria-label="ÍETP" class="whitespace-nowrap border border-gray-200 p-2 font-medium">ÍETP <x-ayuda termino="ÍETP" /></th>
                                </tr>
                            </thead>
                            <tbody>
                                {{--
                                    $filas ya llega con el ÍETP calculado por
                                    FrecuentacionController::resultados(): la
                                    vista no vuelve a llamar a
                                    Frecuentacion::ietp() por su cuenta, mismo
                                    criterio que Involucrados con sus
                                    normalizados ya resueltos.
                                --}}
                                @foreach($filas as $fila)
                                    <tr class="hover:bg-gray-50">
                                        <td class="border border-gray-200 p-2 text-gray-900">
                                            {{ $fila['sitio']->nombre }}
                                        </td>
                                        <td class="border border-gray-200 p-2 text-center">
                                            {{ \App\Matrices\Frecuentacion::dato($fila['sitio']->det) }}
                                        </td>
                                        <td class="border border-gray-200 p-2 text-center">
                                            {{ \App\Matrices\Frecuentacion::indice($fila['ietp']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </x-tabla-desplazable>

                    {{--
                        El ÍEFT del territorio, destacado como un total que se
                        lee de un vistazo -no como una fila más de la tabla de
                        arriba-: es la suma de todos los ÍETP, un número del
                        TERRITORIO, no de un sitio.
                    --}}
                    <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-5">
                        <p class="text-sm text-indigo-900">
                            ÍEFT — Índice Espacial de Frecuentación Turística del territorio
                            <x-ayuda termino="ÍEFT" />
                        </p>
                        <p class="mt-1 text-4xl font-semibold text-indigo-900 tabular-nums">{{ \App\Matrices\Frecuentacion::indice($ieft) }}</p>
                    </div>
                    </div>

                </x-tarjeta>
        </div>
    @endif
</x-app-layout>
