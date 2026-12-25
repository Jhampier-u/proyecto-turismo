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
        <x-migas :zona="$zona" :tramos="[...$tramos, [$nombre, $evaluacion->ruta('edit')]]" actual="Formulario" />
        <x-cabecera-matriz :nombre="$nombre" :zona="$zona" apartado="Formulario" />
        <x-franja-matriz :evaluacion="$evaluacion"
                         :niveles="$esEscala ? $instrumento->niveles : null"
                         :neutra="$esEscala && $instrumento->neutra" />
        @include('operativo.producto.pestanas', ['activa' => 'formulario'])
    </x-slot>

    <div class="py-6 sm:py-8">
            <div class="lg:grid lg:grid-cols-[1fr_256px] lg:gap-6 lg:items-start">
            <div class="lg:min-w-0">
            <x-flash-exito />

            {{-- El error de cada campo está junto al campo, que puede quedar
                 miles de píxeles más abajo. --}}
            @if($errors->any())
                <div role="alert" class="mb-6 bg-red-50 border border-red-200 text-red-800 p-4 rounded-xl">
                    No se ha guardado: {{ $errors->count() === 1 ? 'hay 1 respuesta que falta o no es válida' : "hay {$errors->count()} respuestas que faltan o no son válidas" }}. Están señaladas en rojo.
                </div>
            @endif

            <form method="POST" action="{{ $evaluacion->ruta('update') }}" id="form-producto">
                @csrf
                <x-aviso-cambios />

                    @if($entrada['varias'] !== null)
                        <x-tarjeta class="mb-6">
                            <label for="nombre" class="block text-sm font-semibold text-gray-900 mb-2">Nombre del {{ $entrada['varias']['uno'] }}</label>
                            <input type="text" name="nombre" id="nombre" maxlength="150" value="{{ old('nombre', $evaluacion->nombre) }}" @disabled($bloqueado)
                                   class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100">
                            @error('nombre')<p class="text-sm text-red-600 mt-2 font-medium">{{ $message }}</p>@enderror
                        </x-tarjeta>
                    @endif

                    @include('operativo.producto.campos-' . $instrumento->vista())

                    <x-tarjeta class="mb-6 grid gap-6 xl:grid-cols-2">
                        @foreach(['observaciones' => ['Observaciones', 'Lo que convenga recordar de esta evaluación.'], 'acciones_mejora' => ['Acciones de mejora propuestas', 'Qué se propone hacer a partir de estos resultados.']] as $campo => [$etiqueta, $ayuda])
                            <div>
                                <label for="{{ $campo }}" class="block text-sm font-semibold text-gray-900">{{ $etiqueta }}</label>
                                <p class="text-sm text-gray-600 mb-2">{{ $ayuda }} Opcional.</p>
                                <textarea name="{{ $campo }}" id="{{ $campo }}" rows="4" maxlength="5000" @disabled($bloqueado)
                                          class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100">{{ old($campo, $evaluacion->$campo) }}</textarea>
                                @error($campo)<p class="text-sm text-red-600 mt-2 font-medium">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </x-tarjeta>

                    <x-acciones-formulario :bloqueado="$bloqueado" :validada="$validada" />
            </form>

            </div>

            <x-barra-lateral-formulario :zona="$zona" :secciones="$instrumento->indice($evaluacion->respuestas)" :bloqueado="$bloqueado"
                                        formulario="form-producto" :total="$avance['total']" :respondidos="$avance['respondidos']" :validada="$validada" />

            </div>
    </div>
</x-app-layout>
