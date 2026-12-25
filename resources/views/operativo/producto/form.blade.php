@php
    $esJefe    = auth()->user()->esJefe();
    $validada  = $evaluacion->validada();
    $bloqueado = $validada && ! $esJefe;
    $esEscala  = $instrumento instanceof \App\Matrices\Producto\Escala;

    $tramos = [['Producto', route('operativo.producto.panel', $zona->id)]];
    if ($entrada['varias'] !== null) {
        $tramos[] = [$entrada['nombre'], route('operativo.producto.matriz.edit', [$zona->id, $evaluacion->matriz])];
    }
    $nombre = $evaluacion->nombre !== '' ? $evaluacion->nombre : $entrada['nombre'];
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-cabecera-matriz :nombre="$nombre" :zona="$zona" apartado="Formulario" />
    </x-slot>

    <div class="py-12">

            <x-migas :zona="$zona" :tramos="[...$tramos, [$nombre, $evaluacion->ruta('edit')]]" actual="Formulario" />
            @include('operativo.producto.pestanas', ['activa' => 'formulario'])

            <div class="lg:grid lg:grid-cols-[1fr_256px] lg:gap-6 lg:items-start">
            <div class="lg:min-w-0">

            <x-franja-matriz :evaluacion="$evaluacion"
                             :niveles="$esEscala ? $instrumento->niveles : null"
                             :neutra="$esEscala && $instrumento->neutra" />

            <x-flash-exito />

            {{-- El error de cada campo está junto al campo, que puede quedar
                 miles de píxeles más abajo. --}}
            @if($errors->any())
                <div role="alert" class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded shadow-sm">
                    No se ha guardado: {{ $errors->count() === 1 ? 'hay 1 respuesta que falta o no es válida' : "hay {$errors->count()} respuestas que faltan o no son válidas" }}. Están señaladas en rojo.
                </div>
            @endif

            <form method="POST" action="{{ $evaluacion->ruta('update') }}" id="form-producto">
                @csrf
                <x-aviso-cambios />

                <x-tarjeta class="mb-6">
                    @if($entrada['varias'] !== null)
                        <div class="mb-6">
                            <label for="nombre" class="block text-sm font-bold text-gray-700 mb-2">Nombre del {{ $entrada['varias']['uno'] }}</label>
                            <input type="text" name="nombre" id="nombre" maxlength="150" value="{{ old('nombre', $evaluacion->nombre) }}" @disabled($bloqueado)
                                   class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100">
                            @error('nombre')<p class="text-sm text-red-600 mt-2 font-medium">{{ $message }}</p>@enderror
                        </div>
                    @endif

                    @include('operativo.producto.campos-' . $instrumento->vista())

                    @foreach(['observaciones' => ['Observaciones', 'Lo que convenga recordar de esta evaluación.'], 'acciones_mejora' => ['Acciones de mejora propuestas', 'Qué se propone hacer a partir de estos resultados.']] as $campo => [$etiqueta, $ayuda])
                        <div class="bg-gray-50 border-l-4 border-gray-400 p-5 rounded mb-6">
                            <label for="{{ $campo }}" class="block text-sm font-bold text-gray-700">{{ $etiqueta }}</label>
                            <p class="text-sm text-gray-600 mb-2">{{ $ayuda }} Opcional.</p>
                            <textarea name="{{ $campo }}" id="{{ $campo }}" rows="3" maxlength="5000" @disabled($bloqueado)
                                      class="w-full border-gray-300 rounded shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100">{{ old($campo, $evaluacion->$campo) }}</textarea>
                            @error($campo)<p class="text-sm text-red-600 mt-2 font-medium">{{ $message }}</p>@enderror
                        </div>
                    @endforeach

                    @unless($bloqueado)
                        <div class="flex flex-wrap justify-end mt-8 gap-4 pt-4 border-t">
                            @if($validada)
                                <x-aviso-reapertura class="w-full mb-1" />
                            @endif
                            <x-boton variante="secundario" tamano="grande" name="accion_estado" value="borrador">Guardar borrador</x-boton>
                            @if($esJefe)
                                <x-boton tamano="grande" name="accion_estado" value="confirmado"
                                         data-confirmar="El equipo ya no podrá editarla. Tú podrás reabrirla guardando un borrador."
                                         data-confirmar-titulo="¿Validar esta matriz?"
                                         data-confirmar-boton="Validar">Validar</x-boton>
                            @endif
                        </div>
                    @endunless
                </x-tarjeta>
            </form>

            </div>

            <x-barra-lateral-formulario :zona="$zona" :secciones="$instrumento->indice($evaluacion->respuestas)" :bloqueado="$bloqueado"
                                        formulario="form-producto" :total="$avance['total']" :respondidos="$avance['respondidos']" :validada="$validada" />

            </div>
    </div>
</x-app-layout>
