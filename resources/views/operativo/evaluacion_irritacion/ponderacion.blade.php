<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="irritacion" actual="Resultados" />
        <x-cabecera-matriz clave="irritacion" :zona="$zona" apartado="Resultados" :evaluacion="$evaluacion" />
        <x-pestanas-matriz clave="irritacion" :zona="$zona" activa="resultados" />
    </x-slot>

    @php
        // Los dos bloques se responden por separado y pueden completarse en
        // momentos distintos: con cualquiera de los dos promedios en null la
        // matriz sigue a medias, y pintarlo como 0.00 se leería como una
        // irritación mínima real que nadie ha medido todavía.
        $sinDatos = ! $evaluacion
            || $evaluacion->visitantes_promedio === null
            || $evaluacion->residentes_promedio === null;
    @endphp

    @if($sinDatos)
        <x-matriz-sin-resultados
            nombre="Índice de Irritación"
            :zona="$zona"
            ruta-formulario="operativo.evaluacion_irritacion.edit">
            Hacen falta los dos bloques —visitantes y residentes— respondidos por completo.
        </x-matriz-sin-resultados>
    @else

    <div class="py-6">
            <x-flash-exito />
            <x-validacion :zona="$zona" clave="irritacion" />

            <x-tarjeta :padding="false" class="overflow-hidden p-4 sm:p-6">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div class="bg-sky-50 border border-sky-200 rounded-lg p-5 text-center">
                        <p class="text-sm text-sky-700">Visitantes</p>
                        <p class="text-4xl font-semibold text-sky-700 mt-1">
                            {{ number_format($evaluacion->visitantes_promedio, 2) }}
                        </p>
                        <x-insignia-clasificacion-irritacion :valor="$evaluacion->clasificacion_visitantes" class="mt-2" />
                        <p class="text-sm text-gray-600 mt-3">
                            {{ $interpretaciones['visitantes'][$evaluacion->clasificacion_visitantes] }}
                        </p>
                    </div>
                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-5 text-center">
                        <p class="text-sm text-amber-700">Residentes</p>
                        <p class="text-4xl font-semibold text-amber-700 mt-1">
                            {{ number_format($evaluacion->residentes_promedio, 2) }}
                        </p>
                        <x-insignia-clasificacion-irritacion :valor="$evaluacion->clasificacion_residentes" class="mt-2" />
                        <p class="text-sm text-gray-600 mt-3">
                            {{ $interpretaciones['residentes'][$evaluacion->clasificacion_residentes] }}
                        </p>
                    </div>
                </div>

                {{-- Detalle por bloque, cada uno con sus propios seis atributos:
                     cruzarlos en una sola tabla mezclaría dos poblaciones
                     distintas, igual que evita el controlador al no combinarlos
                     en un índice único. Un solo bucle sobre $bloques
                     (Irritacion::BLOQUES, que pasa el controlador) en vez de un
                     array literal de pares: el conjunto de bloques ya vive
                     declarado una sola vez en el instrumento. --}}
                <div class="grid xl:grid-cols-2 gap-x-6 gap-y-8 items-start">
                @foreach($bloques as $bloque)
                    <div class="min-w-0">
                    <h4 class="text-base font-semibold text-gray-900 mb-2">{{ $bloque['titulo'] }}</h4>
                    <x-tabla-desplazable>
                        <table class="min-w-full text-sm border-collapse border border-gray-200">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="border border-gray-200 p-2 font-medium text-left">Atributo</th>
                                    <th class="border border-gray-200 p-2 font-medium">Valor</th>
                                    <th class="border border-gray-200 p-2 font-medium">Clasificación</th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- clasificacionDe() vive en el modelo, no aquí: es la
                                     misma razón por la que $etiquetas y $bloques llegan
                                     por el controlador y no por App\Matrices\Irritacion
                                     directo. --}}
                                @foreach($bloque['campos'] as $campo)
                                    <tr>
                                        <td class="border border-gray-200 p-2">{{ $etiquetas[$campo] }}</td>
                                        <td class="border border-gray-200 p-2 text-center">{{ $evaluacion->$campo }}</td>
                                        <td class="border border-gray-200 p-2 text-center">
                                            <x-insignia-clasificacion-irritacion :valor="$evaluacion->clasificacionDe($campo)" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </x-tabla-desplazable>
                    </div>
                @endforeach
                </div>

            </x-tarjeta>
    </div>
    @endif
</x-app-layout>
