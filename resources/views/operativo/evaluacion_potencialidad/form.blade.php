<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="potencialidad" actual="Formulario" />
        <x-cabecera-matriz clave="potencialidad" :zona="$zona" apartado="Formulario">
            @if($user->esJefe())
            <form method="POST"
                  action="{{ route('operativo.evaluacion_potencialidad.reconfigurar', $zona->id) }}"
                  data-confirmar="Se restaurará la selección completa."
                  data-confirmar-titulo="¿Activar todos los campos?"
                  data-confirmar-boton="Activar todos">
                @csrf
                {{-- Iba con `style=` en línea, que es por lo que ningún
                     barrido de botones escritos a mano lo encontraba: los
                     buscaban por `class`. --}}
                <x-boton variante="secundario">
                    ↺ Activar todos los campos
                </x-boton>
            </form>
            @endif
        </x-cabecera-matriz>
        <x-franja-matriz :evaluacion="$evaluacion" :niveles="$niveles" />
        <x-pestanas-matriz clave="potencialidad" :zona="$zona" activa="formulario" />
    </x-slot>

    @php
        $isConfirmado    = $evaluacion->exists && $evaluacion->estado === 'confirmado';
        // Un solo motivo desde que el admin edita. esEquipo() se cambia por
        // ! esJefe() para que el admin también encuentre cerrada una matriz
        // validada, como decidió el diseño.
        $soloLectura     = $isConfirmado && ! $user->esJefe();
        $puedeConfigurar = ($user->esJefe()) && !$soloLectura;
        $puedeCalificar  = !$soloLectura;

        $areaConfig = [
            'Recursos Naturales'    => ['secs'=>array_filter($secciones,fn($k)=>str_starts_with($k,'RN'),ARRAY_FILTER_USE_KEY)],
            'Recursos Culturales'   => ['secs'=>array_filter($secciones,fn($k)=>str_starts_with($k,'RC'),ARRAY_FILTER_USE_KEY)],
            'Planta Turística'      => ['secs'=>array_filter($secciones,fn($k)=>str_starts_with($k,'PT'),ARRAY_FILTER_USE_KEY)],
            'Tipologías de Turismo' => ['secs'=>array_filter($secciones,fn($k)=>$k==='Tipologías de Turismo',ARRAY_FILTER_USE_KEY)],
            'Infraestructura'       => ['secs'=>array_filter($secciones,fn($k)=>$k==='Infraestructura',ARRAY_FILTER_USE_KEY)],
            'Factores Exógenos'     => ['secs'=>array_filter($secciones,fn($k)=>in_array($k,['Afluencia Turística','Marketing Turístico','Superestructura']),ARRAY_FILTER_USE_KEY)],
        ];
    @endphp

    {{--
        Aquí había un contenedor de página escrito como estilo en línea
        —max-width:1160px;margin:0 auto—, resto de cuando esta vista traía su
        propio CSS de layout. Al no ser una clase de Tailwind no aparecía en
        la búsqueda que encontró los otros 28, y sin quitarlo Potencialidad se
        habría quedado en 1160px mientras las demás matrices pasaban a 1440.

        Se borra sin sustituirlo: el layout ya envuelve todo el contenido en
        <x-contenedor>, y poner otro aquí aplicaría su padding dos veces.
    --}}
    <div class="py-6 sm:py-8">
        {{-- Mensajes ─────────────────────────────────────────────────────── --}}
        <x-flash-exito />

        @error('campos')
        <div class="mb-6 bg-red-50 border border-red-200 text-red-800 p-4 rounded-xl">{{ $message }}</div>
        @enderror

        @if($user->esEquipo() && !$isConfirmado)
        <div class="mb-6 bg-indigo-50 border border-indigo-200 text-indigo-800 rounded-xl p-4 text-sm">
            Solo el <strong>Jefe de Zona</strong> puede activar o desactivar campos. Tú puedes calificar los campos activos.
        </div>
        @endif

        @if($puedeConfigurar)
        <div class="bg-indigo-50 border border-indigo-200 text-indigo-800 rounded-xl p-4 mb-6 text-sm">
            <strong class="font-semibold">Modo Jefe:</strong> usa los interruptores para activar o
            desactivar un campo según la realidad de tu zona. Solo los campos activos se incluyen
            en el cálculo final.
        </div>
        @endif

        @php
            // El índice de la barra lateral: una entrada por área -las
            // mismas seis que ya recorre el cuerpo, más abajo-, contada
            // sobre los campos ACTIVOS de cada una, no sobre todos los que
            // declara Potencialidad::SECCIONES. El Jefe decide qué
            // criterios aplican (PotencialidadCamposActivos), así que el
            // denominador de cada área se mueve igual que el de la
            // cabecera -ver el comentario de <x-barra-lateral-formulario>-.
            //
            // Un área que el Jefe dejó sin ningún campo activo no tiene
            // fracción que enseñar -sería un "0 de 0" que el componente
            // pintaría con su marcador de completa, sin serlo-, así que se
            // omite del índice en vez de fingir un dato.
            $indiceAreas = collect($areaConfig)
                ->map(function ($areaData, $areaName) use ($camposActivos, $evaluacion) {
                    $camposArea  = collect($areaData['secs'])->flatMap(fn($campos) => array_keys($campos))->all();
                    $activosArea = array_values(array_intersect($camposArea, $camposActivos));

                    return [
                        'ancla'       => 'area-' . Str::slug($areaName),
                        'etiqueta'    => $areaName,
                        'total'       => count($activosArea),
                        'respondidos' => \App\Servicios\EstadoZona::criteriosRespondidosDe($evaluacion, $activosArea),
                    ];
                })
                ->filter(fn($seccion) => $seccion['total'] > 0)
                ->values()
                ->all();

            // Misma idea para la cabecera: el override de
            // <x-barra-lateral-formulario> exige :total y :respondidos
            // juntos, los dos sobre los campos activos -nunca sobre los 156
            // fijos del registro-.
            $totalActivos       = count($camposActivos);
            $respondidosActivos = \App\Servicios\EstadoZona::criteriosRespondidosDe($evaluacion, $camposActivos);
        @endphp

        <div class="lg:grid lg:grid-cols-[1fr_256px] lg:gap-6 lg:items-start">
        <div class="lg:min-w-0">
            <form method="POST"
                  action="{{ route('operativo.evaluacion_potencialidad.update', $zona->id) }}"
                  id="pt-form">
              @csrf
              <x-aviso-cambios />

              @foreach($areaConfig as $areaName => $areaData)
                @php

                    // Contar campos visibles y activos en esta área
                    $totalArea = 0; $activosArea = 0;
                    foreach ($areaData['secs'] as $sec => $camposSec) {
                        foreach ($camposSec as $campo => $lbl) {
                            $esVisible = $puedeConfigurar || in_array($campo, $camposActivos);
                            if ($esVisible) $totalArea++;
                            if (in_array($campo, $camposActivos)) $activosArea++;
                        }
                    }
                    if ($totalArea === 0) continue;
                    $numeroArea = ($numeroArea ?? 0) + 1;
                @endphp

                <section id="area-{{ Str::slug($areaName) }}" x-data="{ open: true }"
                         class="mb-6 scroll-mt-4 bg-white border border-gray-200/80 rounded-xl shadow-sm overflow-hidden">
                  <h3>
                    <button type="button" @click="open = !open" :aria-expanded="open"
                            class="w-full flex items-center gap-3 px-4 sm:px-6 py-4 text-left hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-600">
                      <span aria-hidden="true" class="shrink-0 w-8 h-8 flex items-center justify-center rounded-lg bg-indigo-50 text-sm font-semibold text-indigo-700">{{ $numeroArea }}</span>
                      <span class="flex-1 min-w-0 sm:flex sm:items-baseline sm:justify-between sm:gap-4">
                        <span class="block text-lg font-semibold text-gray-900 leading-snug">{{ $areaName }}</span>
                        <span class="block shrink-0 text-sm text-gray-600 tabular-nums">{{ $activosArea }} activos · {{ $totalArea }} campos</span>
                      </span>
                      <svg aria-hidden="true" class="shrink-0 w-5 h-5 text-gray-500 transition-transform" :class="{ 'rotate-180': open }"
                           fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                      </svg>
                    </button>
                  </h3>

                  <div x-show="open">
                    @foreach($areaData['secs'] as $secNombre => $todosCampos)
                      @php
                          // Jefe ve todos; otros solo ven activos
                          $camposSeccion = $puedeConfigurar
                              ? $todosCampos
                              : array_filter($todosCampos, fn($c) => in_array($c, $camposActivos), ARRAY_FILTER_USE_KEY);
                          if (empty($camposSeccion)) continue;

                          $nombreCorto = preg_replace('/^(RN|RC|PT) — /', '', $secNombre);
                          $activosSec  = count(array_filter(array_keys($todosCampos), fn($c) => in_array($c, $camposActivos)));
                          $totalSec    = count($camposSeccion);

                          // ID único para esta sección (usado en Alpine)
                          $secId = Str::slug($secNombre);
                          $camposJson = json_encode(array_keys($camposSeccion));
                          $activosJson = json_encode($camposActivos);

                          // Calificación inicial de cada criterio de la
                          // sección, para el x-data que lee el componente de
                          // criterio (pildoras).
                          // Un campo desactivado no viaja en la petición, y
                          // al repintar conserva lo guardado por si vuelve a
                          // activarse, igual que al guardar.
                          $valoresIniciales = \App\Servicios\RespuestasIniciales::de(
                              $evaluacion,
                              array_keys($camposSeccion),
                              array_diff(array_keys($camposSeccion), $camposActivos)
                          );
                      @endphp

                      {{-- Sección ──────────────────────────────────────── --}}
                      <div x-data="ptSection({{ $camposJson }}, {{ $activosJson }}, @js($valoresIniciales))"
                           x-init="init()">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-4 sm:px-6 py-2.5 bg-gray-50 border-y border-gray-200">
                          <h4 class="flex-1 min-w-0 text-sm font-semibold text-gray-800">
                            {{ $nombreCorto }}
                            <span class="ml-1 font-normal text-gray-600 tabular-nums" x-text="activosCount + '/{{ $totalSec }}'"></span>
                          </h4>
                          @if($puedeConfigurar)
                          <div class="flex gap-4 text-sm font-medium text-indigo-700">
                            <button type="button" class="hover:underline" aria-label="Activar todos los campos de {{ $nombreCorto }}"
                                    @click="selectAll(true); $dispatch('formulario-cambiado')">Todos</button>
                            <button type="button" class="hover:underline" aria-label="Desactivar todos los campos de {{ $nombreCorto }}"
                                    @click="selectAll(false); $dispatch('formulario-cambiado')">Ninguno</button>
                          </div>
                          @endif
                        </div>

                        <div class="px-4 sm:px-6 divide-y divide-gray-200">
                        @foreach($camposSeccion as $campo => $label)
                          <div class="relative md:flex md:items-center md:gap-3"
                               :class="{ 'opacity-60': !states['{{ $campo }}'] }">

                            {{-- ── JEFE: toggle switch interactivo ────── --}}
                            @if($puedeConfigurar)
                              <label class="absolute left-0 top-3 md:relative md:top-0 shrink-0 cursor-pointer" title="Activar / desactivar campo">
                                <input type="checkbox"
                                       name="campos[]"
                                       value="{{ $campo }}"
                                       aria-label="Activar {{ $label }}"
                                       class="peer sr-only"
                                       x-model="states['{{ $campo }}']"
                                       @change="updateCount()">
                                <div class="w-9 h-5 rounded-full p-0.5 transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-offset-2 peer-focus-visible:ring-indigo-600"
                                     :class="states['{{ $campo }}'] ? 'bg-indigo-600' : 'bg-gray-300'">
                                  <div class="w-4 h-4 rounded-full bg-white shadow transition-transform"
                                       :class="states['{{ $campo }}'] ? 'translate-x-4' : ''">
                                  </div>
                                </div>
                              </label>

                            {{-- ── EQUIPO: dot + hidden input ──────────── --}}
                            @elseif(!$soloLectura)
                              @if(in_array($campo, $camposActivos))
                                <input type="hidden" name="campos[]" value="{{ $campo }}">
                                <span class="absolute left-0 top-[1.125rem] md:static shrink-0 w-2.5 h-2.5 rounded-full bg-green-500" title="Campo activo"></span>
                              @else
                                <span class="absolute left-0 top-[1.125rem] md:static shrink-0 w-2.5 h-2.5 rounded-full bg-gray-300" title="Campo inactivo"></span>
                              @endif

                            {{-- ── ADMIN: dot indicador ────────────────── --}}
                            @else
                              <span class="absolute left-0 top-[1.125rem] md:static shrink-0 w-2.5 h-2.5 rounded-full {{ in_array($campo, $camposActivos) ? 'bg-green-500' : 'bg-gray-300' }}"
                                    title="{{ in_array($campo, $camposActivos) ? 'Campo activo' : 'Campo inactivo' }}">
                              </span>
                            @endif

                            {{-- Criterio: nombre + escala con el mismo
                                 componente que ya usan Paisaje, FIT, FET y
                                 Percepción, en vez del <select> / insignia de
                                 antes. :bloqueado sigue siendo $soloLectura
                                 -lectura por rol o evaluación confirmada,
                                 fijo al renderizar-; :activo-expr es lo
                                 nuevo: el servidor ya ignoraba la
                                 calificación de un campo inactivo sin
                                 importar lo que se enviara (prepararDatos()
                                 la descarta y conserva el valor guardado), así
                                 que nunca hubo un bug de datos, pero las
                                 píldoras seguían respondiendo al clic con la
                                 fila ya atenuada -un control
                                 que reacciona cuando no debería-. states() ya
                                 existe en este x-data para el toggle; solo
                                 hacía falta pasarle su nombre al componente
                                 para que también gobierne el disabled de cada
                                 radio, en vivo y sin recargar. --}}
                            <div class="flex-1 min-w-0">
                              <x-criterio-pildoras
                                  :campo="$campo"
                                  :criterio="['nombre' => $label, 'niveles' => $niveles]"
                                  :bloqueado="$soloLectura"
                                  :activo-expr="'states[\'' . $campo . '\']'" />
                            </div>

                          </div>
                        @endforeach
                        </div>
                      </div>
                    @endforeach
                  </div>
                </section>
              @endforeach

              <div class="pt-footer">
                <x-acciones-formulario :bloqueado="$soloLectura" :validada="$isConfirmado" sustantivo="evaluación" />
              </div>
            </form>
        </div>{{-- /lg:min-w-0 --}}

        <x-barra-lateral-formulario
            clave="potencialidad"
            :zona="$zona"
            :secciones="$indiceAreas"
            :bloqueado="$soloLectura"
            formulario="pt-form"
            :total="$totalActivos"
            :respondidos="$respondidosActivos" />

        </div>{{-- /lg:grid --}}
    </div>

    <script>
        // ── Componente Alpine por sección ─────────────────────────────────────
        // `valoresIniciales` alimenta al componente de criterio (pildoras),
        // que lee y escribe en `valores` -no en `states`, que sigue siendo
        // solo el activo/inactivo del toggle-. Vienen en dos objetos
        // separados porque son dos preguntas distintas por criterio: "¿cuenta
        // para el cálculo?" y "¿qué calificación tiene?".
        function ptSection(campos, activosList, valoresIniciales) {
            const initStates = {};
            campos.forEach(c => { initStates[c] = activosList.includes(c); });
            return {
                states: { ...initStates },
                valores: { ...valoresIniciales },
                activosCount: 0,
                init() {
                    this.activosCount = campos.filter(c => this.states[c]).length;
                },
                updateCount() {
                    this.activosCount = campos.filter(c => this.states[c]).length;
                },
                selectAll(val) {
                    campos.forEach(c => { this.states[c] = val; });
                    this.activosCount = val ? campos.length : 0;
                }
            };
        }
    </script>
</x-app-layout>
