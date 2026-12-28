@php
    $volver = $curso->exists ? route('plataforma.cursos.show', $curso) : route('plataforma.formacion');
    $campo  = 'w-full border-gray-300 rounded-md shadow-sm text-base focus:ring-indigo-500 focus:border-indigo-500';
    $vacia  = ['id' => '', 'fecha' => '', 'desde' => '', 'hasta' => ''];
    $enviadas = session()->hasOldInput() ? array_values((array) old('sesiones', []))
        : $curso->sesiones->map(fn ($s) => ['id' => $s->id, 'fecha' => $s->fecha->toDateString(), 'desde' => $s->desde, 'hasta' => $s->hasta])->all();
    $filas = [];
    foreach ($enviadas as $i => $fila) {
        $filas[$i] = array_map(fn ($v) => is_scalar($v) ? (string) $v : '', array_intersect_key((array) $fila, $vacia)) + $vacia;
        foreach (['fecha', 'desde', 'hasta'] as $nombre) {
            if ($errors->has("sesiones.{$i}.{$nombre}")) {
                $filas[$i]['_errores'][$nombre] = $errors->first("sesiones.{$i}.{$nombre}");
            }
        }
    }
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-volver :href="$volver" :a="$curso->exists ? $curso->titulo : 'Formación'" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">{{ $curso->exists ? 'Editar curso' : 'Nuevo curso' }}</h2>
    </x-slot>

    <div class="py-6">
        <form method="POST" action="{{ $curso->exists ? route('plataforma.cursos.update', $curso) : route('plataforma.cursos.store') }}" class="grid gap-6 items-start lg:grid-cols-2">
            @csrf
            @if($curso->exists) @method('PUT') @endif

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Curso</h3>
                <div class="grid sm:grid-cols-2 gap-x-6 gap-y-5">
                    @unless($curso->exists)
                        <div class="sm:col-span-2">
                            <label for="organizacion_id" class="block text-sm text-gray-700 mb-2">Cliente</label>
                            <select id="organizacion_id" name="organizacion_id" required class="{{ $campo }}">
                                <option value="">Elige…</option>
                                @foreach($clientes as $id => $nombre)
                                    <option value="{{ $id }}" @selected((string) old('organizacion_id', $elegido) === (string) $id)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('organizacion_id')" class="mt-2" />
                        </div>
                    @endunless
                    <div class="sm:col-span-2"><x-campo nombre="titulo" etiqueta="Título" :valor="$curso->titulo" maxlength="150" required autocomplete="off" /></div>
                    <div class="sm:col-span-2">
                        <label for="descripcion" class="block text-sm text-gray-700 mb-2">Descripción (opcional)</label>
                        <textarea id="descripcion" name="descripcion" rows="3" maxlength="2000" class="{{ $campo }}">{{ old('descripcion', $curso->descripcion) }}</textarea>
                        <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
                    </div>
                    <div>
                        <label for="modalidad" class="block text-sm text-gray-700 mb-2">Modalidad</label>
                        <select id="modalidad" name="modalidad" required class="{{ $campo }}">
                            @foreach(\App\Models\Curso::MODALIDADES as $clave => $etiqueta)
                                <option value="{{ $clave }}" @selected(old('modalidad', $curso->modalidad) === $clave)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('modalidad')" class="mt-2" />
                    </div>
                    <x-campo nombre="lugar" etiqueta="Dirección o enlace (opcional)" :valor="$curso->lugar" maxlength="500" autocomplete="off" />
                    <x-campo nombre="horas" etiqueta="Horas" tipo="number" min="1" max="999" :valor="$curso->horas" required ayuda="Salen en el certificado." />
                    <x-campo nombre="cupo" etiqueta="Plazas (opcional)" tipo="number" min="1" max="999" :valor="$curso->cupo" placeholder="Sin límite" />
                    <x-campo nombre="asistencia_minima" etiqueta="Asistencia mínima (%)" tipo="number" min="1" max="100" :valor="$curso->asistencia_minima" required ayuda="Para recibir el certificado." />
                </div>
            </x-tarjeta>

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-1">Sesiones</h3>
                <p class="mb-4 text-sm text-gray-600">En hora de Ecuador.</p>
                <x-input-error :messages="$errors->get('sesiones')" class="mb-3" />

                <div x-data="filasRepetibles(@js($filas), @js($vacia), {{ \App\Http\Controllers\Plataforma\CursoController::MAX_SESIONES }})">
                    <template x-for="(fila, i) in filas" :key="fila._id">
                        <fieldset data-fila class="border-b border-gray-200 pb-4 mb-4">
                            <legend class="sr-only" x-text="'Sesión ' + (i + 1)"></legend>
                            <input type="hidden" :name="`sesiones[${i}][id]`" :value="fila.id">
                            <div class="grid grid-cols-2 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_auto] gap-3 items-start">
                                @foreach(['fecha' => ['Fecha', 'date'], 'desde' => ['Desde', 'time'], 'hasta' => ['Hasta', 'time']] as $nombre => [$etiqueta, $tipo])
                                    <div class="{{ $nombre === 'fecha' ? 'col-span-2 sm:col-span-1' : '' }}">
                                        <label :for="'sesion-' + fila._id + '-{{ $nombre }}'" class="block text-sm text-gray-700 mb-2">{{ $etiqueta }}</label>
                                        <input type="{{ $tipo }}" required :id="'sesion-' + fila._id + '-{{ $nombre }}'" :name="`sesiones[${i}][{{ $nombre }}]`" x-model="fila.{{ $nombre }}" class="{{ $campo }}">
                                        <p x-show="fila._errores.{{ $nombre }}" x-text="fila._errores.{{ $nombre }}" class="mt-2 text-sm text-red-600"></p>
                                    </div>
                                @endforeach
                                <button type="button" @click="quitar(fila._id)" x-show="filas.length > 1" :aria-label="'Quitar la sesión ' + (i + 1)"
                                        class="col-span-2 sm:col-span-1 justify-self-start sm:mt-9 text-sm text-red-700 underline hover:text-red-900">Quitar</button>
                            </div>
                        </fieldset>
                    </template>
                    <x-boton type="button" variante="secundario" x-ref="anadir" @click="anadir()" x-bind:disabled="filas.length >= maximo">+ Añadir sesión</x-boton>
                </div>
            </x-tarjeta>

            <div class="lg:col-span-2 flex items-center justify-end">
                <a href="{{ $volver }}" class="text-base text-gray-600 hover:text-gray-900 mr-4">Cancelar</a>
                <x-boton>{{ $curso->exists ? 'Guardar cambios' : 'Crear curso' }}</x-boton>
            </div>
        </form>
    </div>
</x-app-layout>
