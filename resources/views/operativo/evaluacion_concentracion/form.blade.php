<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="concentracion" actual="Formulario" />
        <x-cabecera-matriz clave="concentracion" :zona="$zona" apartado="Formulario" />
        <x-franja-matriz :evaluacion="$evaluacion" />
        <x-pestanas-matriz clave="concentracion" :zona="$zona" activa="formulario" />
    </x-slot>

    <div class="py-6 sm:py-8">
            @php
                $esJefe         = auth()->user()->esJefe();
                $estaConfirmado = $evaluacion->estado === 'confirmado';
                // Un solo motivo de bloqueo desde que el admin edita: la
                // matriz está validada y tú no eres quien la valida.
                $bloqueado      = $estaConfirmado && ! $esJefe;

                // Total de campos por sección, derivado de las mismas
                // estructuras que ya recorre el formulario más abajo -no un
                // 77 y un 36 sueltos que alguien tendría que corregir a mano
                // si el instrumento ganara o perdiera un subtipo-.
                $totalAtractivos = array_sum(array_map(
                    fn(array $tipos) => array_sum(array_map('count', $tipos)),
                    $atractivos
                ));
                $totalPlanta = array_sum(array_map('count', $planta));

                // El índice de la barra lateral se queda en los DOS grupos
                // de primer nivel -Atractivos y Planta-, no en cada
                // categoría/tipo/sector: con 113 campos en más de una
                // docena de subgrupos, indexarlos todos saturaría una barra
                // de 256px. Arr::flatten() no sirve aquí -aplanado a fondo
                // colapsa hasta las etiquetas y las claves de campo no
                // sobreviven-, así que los nombres de campo se recogen con
                // un bucle explícito, uno por cada forma de anidado.
                //
                // El TOTAL reutiliza $totalAtractivos/$totalPlanta -ya
                // calculados arriba para el contador en vivo de cada
                // sección-, en vez de recalcularlo con count(): un solo
                // sitio fija ese número, no dos que pudieran discreparse el
                // día que el instrumento cambie de forma.
                $camposAtractivos = [];
                foreach ($atractivos as $tipos) {
                    foreach ($tipos as $campos) {
                        $camposAtractivos = array_merge($camposAtractivos, array_keys($campos));
                    }
                }

                $camposPlanta = [];
                foreach ($planta as $campos) {
                    $camposPlanta = array_merge($camposPlanta, array_keys($campos));
                }

                $indiceBloques = [
                    [
                        'ancla'       => 'atractivos',
                        'etiqueta'    => 'Atractivos turísticos',
                        'respondidos' => \App\Servicios\EstadoZona::criteriosRespondidosDe($evaluacion, $camposAtractivos),
                        'total'       => $totalAtractivos,
                    ],
                    [
                        'ancla'       => 'planta',
                        'etiqueta'    => 'Planta turística',
                        'respondidos' => \App\Servicios\EstadoZona::criteriosRespondidosDe($evaluacion, $camposPlanta),
                        'total'       => $totalPlanta,
                    ],
                ];
            @endphp

            <div class="lg:grid lg:grid-cols-[1fr_256px] lg:gap-6 lg:items-start">
            <div class="lg:min-w-0">
            <x-flash-exito />

            {{-- Cada frase en una sola línea a propósito: Blade respeta los
                 saltos de línea del propio fichero, así que una frase que
                 aquí ocupara dos líneas no la encontraría un assertSee() que
                 buscara la frase entera. --}}
            <div class="mb-6 bg-indigo-50 border border-indigo-200 text-indigo-800 p-4 text-sm rounded-xl">
                <p class="font-bold mb-1">Esto no puntúa: cuenta</p>
                <p>Cada campo es una cantidad de atractivos o de establecimientos, sin tope ni desplegable: el 0 es un dato -"no hay ninguno"-, la casilla vacía es "todavía no lo he contado".</p>
            </div>

            <form method="POST" action="{{ route('operativo.evaluacion_concentracion.update', $zona->id) }}" id="form-concentracion">
                @csrf
                <x-aviso-cambios />

                {{-- ═══════════════════ ATRACTIVOS TURÍSTICOS (77) ═══════════════════ --}}
                <x-seccion-formulario id="atractivos" numero="1" titulo="Atractivos Turísticos" ayuda="Manifestaciones culturales y atractivos naturales, dos tablas paralelas del instrumento." relleno>
                    <x-slot:cifras>
                        {{-- "Respondido" incluye el 0 -significa "no hay
                             ninguno", es un dato-, distinto de la casilla
                             vacía: el JavaScript de más abajo cuenta así, no
                             como "valor mayor que cero". --}}
                        <span>Respondidos: <span id="contador-atractivos" class="font-semibold text-gray-900">0</span> / {{ $totalAtractivos }}</span>
                    </x-slot>

                    @foreach($atractivos as $categoria => $tipos)
                        <h4 class="text-base font-semibold text-gray-900 mt-6 first:mt-0 mb-3">{{ $categoria }}</h4>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            @foreach($tipos as $tipo => $campos)
                                {{-- El id del grupo sale del primer campo del
                                     tipo, no de un slug del nombre: un campo
                                     ya es único en las 113 columnas, así que
                                     no hace falta derivar ni comprobar otra
                                     cosa. --}}
                                <x-tarjeta-grupo-concentracion
                                    :titulo="$tipo"
                                    :campos="$campos"
                                    :grupo-id="'gr-at-' . array_key_first($campos)"
                                    seccion="atractivos"
                                    :evaluacion="$evaluacion"
                                    :disabled="$bloqueado" />
                            @endforeach
                        </div>
                    @endforeach
                </x-seccion-formulario>

                {{-- ═══════════════════ PLANTA TURÍSTICA (36) ═══════════════════ --}}
                <x-seccion-formulario id="planta" numero="2" titulo="Planta Turística" ayuda="Diez sectores de establecimientos, cada uno con su propio subtotal." relleno>
                    <x-slot:cifras>
                        <span>Respondidos: <span id="contador-planta" class="font-semibold text-gray-900">0</span> / {{ $totalPlanta }}</span>
                    </x-slot>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach($planta as $sector => $campos)
                            <x-tarjeta-grupo-concentracion
                                :titulo="$sector"
                                :campos="$campos"
                                :grupo-id="'gr-pt-' . array_key_first($campos)"
                                seccion="planta"
                                :evaluacion="$evaluacion"
                                :disabled="$bloqueado" />
                        @endforeach
                    </div>
                </x-seccion-formulario>

                <x-acciones-formulario :bloqueado="$bloqueado" :validada="$estaConfirmado" />
            </form>

            </div>{{-- /lg:min-w-0 --}}

            <x-barra-lateral-formulario clave="concentracion" :zona="$zona" :secciones="$indiceBloques" :bloqueado="$bloqueado" formulario="form-concentracion" />

            </div>{{-- /lg:grid --}}
    </div>

    <script>
        // Subtotales por tipo/sector y contador de respondidos por sección,
        // en vivo y sin dependencias -como el resto del proyecto-: con 113
        // campos, el evaluador necesita saber si va bien sin enviar el
        // formulario para averiguarlo.
        (function () {
            var form = document.getElementById('form-concentracion');
            if (!form) {
                return;
            }

            var campos = Array.prototype.slice.call(form.querySelectorAll('input[data-grupo]'));

            function recalcular() {
                var subtotales  = {};
                var respondidos = {};

                campos.forEach(function (campo) {
                    var grupo   = campo.dataset.grupo;
                    var seccion = campo.dataset.seccion;
                    var valor   = campo.value;

                    // Un hueco vacío suma 0 al subtotal -no hay nada que
                    // contar todavía-, pero NO cuenta como respondido: eso
                    // es justo lo que lo distingue de un 0 tecleado.
                    subtotales[grupo] = (subtotales[grupo] || 0) + (valor === '' ? 0 : (parseInt(valor, 10) || 0));

                    if (valor !== '') {
                        respondidos[seccion] = (respondidos[seccion] || 0) + 1;
                    }
                });

                Object.keys(subtotales).forEach(function (grupo) {
                    var etiqueta = document.getElementById('subtotal-' + grupo);
                    if (etiqueta) {
                        etiqueta.textContent = subtotales[grupo];
                    }
                });

                ['atractivos', 'planta'].forEach(function (seccion) {
                    var contador = document.getElementById('contador-' + seccion);
                    if (contador) {
                        contador.textContent = respondidos[seccion] || 0;
                    }
                });
            }

            form.addEventListener('input', recalcular);

            // Recalcula también al cargar la página: un borrador ya
            // guardado tiene que mostrar sus subtotales y su contador
            // reales desde el primer pintado, no un 0 hasta la primera
            // tecla.
            recalcular();
        })();
    </script>
</x-app-layout>
