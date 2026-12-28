<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('plataforma.formacion')" a="Formación" class="mb-3" />
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div class="min-w-0">
                <h2 class="font-semibold text-2xl text-gray-900 leading-tight [overflow-wrap:anywhere]">{{ $curso->titulo }}</h2>
                <p class="mt-1 text-sm text-gray-600">{{ $curso->organizacion->nombre }}</p>
            </div>
            <div class="flex gap-2">
                <x-boton :href="route('plataforma.cursos.edit', $curso)" variante="secundario">Editar</x-boton>
                <form method="POST" action="{{ route('plataforma.cursos.destroy', $curso) }}"
                      data-confirmar="Se borran sus fechas, su lista, su asistencia y sus materiales. Esta acción no se puede deshacer."
                      data-confirmar-titulo="¿Borrar «{{ $curso->titulo }}»?" data-confirmar-boton="Borrar" data-confirmar-peligro>
                    @csrf @method('DELETE')
                    <x-boton variante="secundario" class="text-red-700">Borrar</x-boton>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />

        <div class="grid grid-cols-1 gap-6">
            <x-tarjeta><x-datos-curso :curso="$curso" /></x-tarjeta>

            <x-tarjeta>
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Asistencia</h3>
                        <p class="mt-1 text-sm text-gray-600">{{ $inscritos->count() === 1 ? '1 persona inscrita' : $inscritos->count() . ' personas inscritas' }}{{ $curso->cupo ? " de {$curso->cupo} plazas" : '' }}</p>
                    </div>
                    @if($porCertificar->isNotEmpty())
                        <form method="POST" action="{{ route('plataforma.cursos.certificar', $curso) }}"
                              data-confirmar="Llevará el nombre, el curso, las horas y las fechas tal como están ahora."
                              data-confirmar-titulo="{{ $porCertificar->count() === 1 ? '¿Emitir 1 certificado?' : '¿Emitir ' . $porCertificar->count() . ' certificados?' }}" data-confirmar-boton="Emitir">
                            @csrf
                            <x-boton>{{ $porCertificar->count() === 1 ? 'Emitir 1 certificado' : 'Emitir ' . $porCertificar->count() . ' certificados' }}</x-boton>
                        </form>
                    @elseif(! $curso->terminado())
                        <p class="text-sm text-gray-600">Los certificados se emiten desde el día de la última sesión.</p>
                    @endif
                </div>

                @if($inscritos->isEmpty())
                    <p class="text-base text-gray-700">Nadie todavía. La administración del cliente elige quién va.</p>
                @else
                    <form id="asistencia" method="POST" action="{{ route('plataforma.cursos.asistencia', $curso) }}">
                        @csrf @method('PUT')
                        <x-tabla-desplazable>
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Persona</th>
                                        @foreach($curso->sesiones as $sesion)
                                            <th class="px-3 py-3 text-center text-sm font-medium text-gray-600 whitespace-nowrap">{{ $sesion->fecha->format('d/m') }}<span class="block">{{ $sesion->desde }}</span></th>
                                        @endforeach
                                        <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Certificado</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach($inscritos as $persona)
                                        @php $certificado = $certificados->get($persona->id); @endphp
                                        <tr>
                                            <td class="px-4 py-3 min-w-[10rem] text-base text-gray-900">{{ $persona->name }}</td>
                                            @foreach($curso->sesiones as $sesion)
                                                <td class="px-3 py-3 text-center">
                                                    <input type="checkbox" name="asistencia[{{ $sesion->id }}][]" value="{{ $persona->id }}" @checked($sesion->asistentes->contains($persona->id))
                                                           aria-label="{{ $persona->name }}, {{ $sesion->fecha->format('d/m') }} a las {{ $sesion->desde }}"
                                                           class="h-6 w-6 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                                </td>
                                            @endforeach
                                            <td class="px-4 py-3 whitespace-nowrap text-sm">
                                                @if($certificado)
                                                    <a href="{{ route('formacion.certificado', $certificado) }}" class="text-indigo-700 hover:underline" aria-label="Descargar el certificado de {{ $persona->name }}">Descargar</a>
                                                    <button form="anular-{{ $certificado->id }}" class="ml-3 text-red-700 underline hover:text-red-900" aria-label="Anular el certificado de {{ $persona->name }}">Anular</button>
                                                @else
                                                    <span class="text-gray-600">{{ $asistencias[$persona->id] ?? 0 }} de {{ $curso->sesiones->count() }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </x-tabla-desplazable>
                        <div class="mt-4 flex justify-end"><x-boton :variante="$porCertificar->isEmpty() ? 'primario' : 'secundario'">Guardar asistencia</x-boton></div>
                    </form>
                    {{-- Fuera del formulario de asistencia: uno dentro de otro no se envía. --}}
                    @foreach($certificados as $certificado)
                        <form id="anular-{{ $certificado->id }}" method="POST" action="{{ route('plataforma.certificados.anular', $certificado) }}"
                              data-confirmar="Quien lo compruebe verá que ya no es válido. Después puedes emitir otro."
                              data-confirmar-titulo="¿Anular el certificado de {{ $certificado->nombre }}?" data-confirmar-boton="Anular" data-confirmar-peligro>@csrf @method('PATCH')</form>
                    @endforeach
                @endif
            </x-tarjeta>

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900">Materiales</h3>
                @if($curso->documentos->isNotEmpty())
                    <ul class="mt-2 divide-y divide-gray-200">
                        @foreach($curso->documentos as $documento)
                            <x-fila-descarga :titulo="$documento->titulo" :detalle="$documento->peso()">
                                <x-boton :href="route('formacion.documento', $documento)" variante="secundario" tamano="compacto" :aria-label="'Descargar ' . $documento->titulo">Descargar</x-boton>
                                <x-borrar-documento :documento="$documento" />
                            </x-fila-descarga>
                        @endforeach
                    </ul>
                @endif
                <x-subir-documento :curso="$curso" class="mt-4" />
            </x-tarjeta>
        </div>
    </div>
</x-app-layout>
