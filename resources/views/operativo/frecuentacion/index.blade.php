<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="frecuentacion" actual="Formulario" />
        <x-cabecera-matriz clave="frecuentacion" :zona="$zona" apartado="Formulario" :estado="$confirmada ? 'validada' : ($sitios->isEmpty() ? null : 'borrador')">
            @if($puedeEditar)
            <x-boton :href="route('operativo.frecuentacion.create', $zona->id)">
                + Nuevo sitio
            </x-boton>
            @endif
        </x-cabecera-matriz>
        <x-pestanas-matriz clave="frecuentacion" :zona="$zona" activa="formulario" />
    </x-slot>

    <div class="py-6">
            <x-flash-exito />

            @if($confirmada)
                {{-- La consecuencia, solo a quien puede provocarla: con la lista
                     validada, solo el jefe la toca. --}}
                <p class="mb-4 text-sm text-gray-700">
                    Lista de sitios validada.
                    @if($puedeEditar)
                        Si añades, editas o borras un sitio, o cambias la Superficie Territorial, vuelve a borrador: hay que validarla de nuevo.
                    @endif
                </p>
            @endif

            {{--
                La franja de resumen sube el recuento de a medias y la acción
                de validar arriba del todo, junto a la tabla: antes vivían
                separados -el botón/aviso solo al final de la página-.
                puedeValidar/avisoValidacion son el mismo mensaje para roles
                distintos (jefe / equipo), así que viajan juntos aquí y ya no
                se repiten al final.
            --}}
            <x-resumen-lista sustantivo="sitio" faltante="sin DET"
                             :total="$sitios->count()"
                             :incompletos="$incompletos"
                             :puede-validar="$puedeValidar"
                             :ruta-validar="route('operativo.frecuentacion.validar', $zona->id)"
                             :aviso-validacion="$avisoValidacion"
                             :jefe="$zona->jefe?->name">
                {{--
                    Sin ST ningún sitio tiene ÍETP y la lista no se puede
                    validar aunque todos los sitios tengan su DET: es la
                    segunda condición de Frecuentación, la que EstadoZona ya
                    distingue de "faltan sitios". En gris se leía como un
                    apunte al margen justo cuando es lo único que bloquea, así
                    que va en ámbar -mismo color que "N sin DET"-, y con la
                    misma frase que usa el panel de la zona (EstadoZona) para
                    no tener dos redacciones del mismo hecho.
                --}}
                @unless($stDefinida)
                    <span class="text-amber-700">falta la Superficie Territorial</span>
                @endunless
            </x-resumen-lista>

            {{--
                La Superficie Territorial (ST): un escalar de la ZONA, uno
                solo para todos los sitios -no una fila más de la tabla de
                abajo-, así que vive en su propia sección con su propio
                formulario y su propio botón de guardar. La franja de arriba
                solo la NOMBRA como dato -no la sustituye-: sigue siendo un
                campo editable con envío propio, y eso no encaja en un
                resumen.
            --}}
            <x-tarjeta :padding="false" class="mb-6 px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
                <div>
                    <h3 aria-label="Superficie Territorial (ST)" class="text-lg font-semibold text-gray-900">Superficie Territorial (ST) <x-ayuda termino="ST" /></h3>
                    <p class="mt-0.5 text-sm text-gray-600">Un solo valor para todos los sitios.</p>
                </div>
                <form method="POST" action="{{ route('operativo.frecuentacion.superficie', $zona->id) }}"
                      class="flex flex-wrap items-center gap-3">
                    @csrf
                    <div>
                        <label for="st" class="sr-only">Superficie Territorial</label>
                        <input type="number" step="any" min="0" name="st" id="st"
                               value="{{ old('st', $config?->st) }}"
                               placeholder="— sin responder —"
                               @disabled(! $puedeEditar)
                               class="w-48 border-gray-300 rounded shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500">
                        @error('st')
                            <span class="text-sm text-red-500 block mt-1">{{ $message }}</span>
                        @enderror
                    </div>
                    @if($puedeEditar)
                        <x-boton>
                            Guardar
                        </x-boton>
                    @endif
                </form>
            </x-tarjeta>

            <x-tarjeta :padding="false" class="overflow-hidden">
                <x-tabla-desplazable>
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Sitio</th>
                                <th aria-label="DET" class="whitespace-nowrap px-6 py-3 text-left text-sm font-medium text-gray-600">DET <x-ayuda termino="DET" /></th>
                                <th class="px-6 py-3 text-left text-sm font-medium text-gray-600">Estado</th>
                                @if($puedeEditar)
                                    <th class="px-6 py-3 text-right text-sm font-medium text-gray-600">Acciones</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($sitios as $sitio)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-gray-900">{{ $sitio->nombre }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ $sitio->det !== null ? \App\Matrices\Frecuentacion::dato($sitio->det) : '— sin responder —' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($sitio->estaCompleto())
                                            <span class="whitespace-nowrap px-2.5 py-0.5 text-sm rounded-full bg-green-100 text-green-800">Completo</span>
                                        @else
                                            <span class="whitespace-nowrap px-2.5 py-0.5 text-sm rounded-full bg-amber-100 text-amber-800">A medias</span>
                                        @endif
                                    </td>
                                    @if($puedeEditar)
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex justify-end gap-2">
                                            <x-boton :href="route('operativo.frecuentacion.edit', ['zona' => $zona->id, 'sitio' => $sitio->id])" variante="secundario" tamano="compacto">Editar</x-boton>
                                            {{--
                                                Mismo aviso que el banner verde, y
                                                por la misma razón: condicionado a
                                                $confirmada para no anunciar una
                                                reapertura que no va a ocurrir
                                                mientras la lista sigue en
                                                borrador.
                                            --}}
                                            <form action="{{ route('operativo.frecuentacion.destroy', ['zona' => $zona->id, 'sitio' => $sitio->id]) }}"
                                                  method="POST"
                                                  data-confirmar="{{ $confirmada ? 'No se puede deshacer. La lista está validada: al borrarlo vuelve a borrador y hay que validarla de nuevo.' : 'Esta acción no se puede deshacer.' }}"
                                                  data-confirmar-titulo="¿Eliminar el sitio «{{ $sitio->nombre }}»?"
                                                  data-confirmar-boton="Eliminar"
                                                  data-confirmar-peligro>
                                                @csrf @method('DELETE')
                                                <x-boton variante="secundario" tamano="compacto" class="text-red-700">Eliminar</x-boton>
                                            </form>
                                        </div>
                                    </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 3 + ($puedeEditar ? 1 : 0) }}"
                                        class="px-6 py-10 text-center text-gray-400">
                                        Todavía sin sitios registrados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-tabla-desplazable>
            </x-tarjeta>

    </div>
</x-app-layout>
