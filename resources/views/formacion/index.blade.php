<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('dashboard')" a="Inicio" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Formación</h2>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />

        <div class="grid gap-6 lg:grid-cols-2 items-start">
            <div class="grid gap-6">
                <x-tarjeta>
                    <h3 class="text-lg font-semibold text-gray-900">Guía rápida</h3>
                    <p class="mt-1 text-sm text-gray-600">Los primeros pasos, en cinco minutos.</p>
                    <x-boton :href="route('formacion.guia', $rol)" class="mt-4">Abrir la guía</x-boton>
                </x-tarjeta>

                <x-tarjeta :padding="false" class="px-6 pt-5 pb-2">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Cursos</h3>
                    @if($cursos->isEmpty())
                        <p class="pb-3 text-sm text-gray-600">{{ $rol === 'admin' ? 'Todavía no hay cursos para tu organización.' : 'No estás en ningún curso.' }}</p>
                    @else
                        <ul class="divide-y divide-gray-200">
                            @foreach($cursos as $curso)
                                <x-fila-descarga :titulo="$curso->titulo" :detalle="$curso->fechas() . ($rol === 'admin' ? ', ' . ($curso->inscritos_count === 1 ? '1 persona inscrita' : $curso->inscritos_count . ' personas inscritas') : '')">
                                    <x-boton :href="route('formacion.curso', $curso)" variante="secundario" tamano="compacto" :aria-label="'Abrir ' . $curso->titulo">Abrir</x-boton>
                                </x-fila-descarga>
                            @endforeach
                        </ul>
                    @endif
                </x-tarjeta>

                @if($certificados->isNotEmpty())
                    <x-tarjeta :padding="false" class="px-6 pt-5 pb-2">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Mis certificados</h3>
                        <ul class="divide-y divide-gray-200">
                            @foreach($certificados as $certificado)
                                <x-fila-descarga :titulo="$certificado->curso" :detalle="'Código ' . $certificado->codigoLegible()">
                                    <x-boton :href="route('formacion.certificado', $certificado)" variante="secundario" tamano="compacto" :aria-label="'Descargar el certificado de ' . $certificado->curso">Descargar</x-boton>
                                </x-fila-descarga>
                            @endforeach
                        </ul>
                    </x-tarjeta>
                @endif

                <x-tarjeta>
                    <h3 class="text-lg font-semibold text-gray-900">Pedir una tutoría</h3>
                    <p class="mt-1 text-sm text-gray-600">Cuéntanos qué necesitas y te respondemos por aquí.</p>
                    <form method="POST" action="{{ route('formacion.tutoria') }}" class="mt-4 space-y-4">
                        @csrf
                        <x-campo nombre="tema" etiqueta="Tema" maxlength="150" required autocomplete="off" placeholder="Ej: cómo leer la Potencialidad" />
                        <div>
                            <label for="detalle" class="block text-sm text-gray-700 mb-2">Detalle (opcional)</label>
                            <textarea id="detalle" name="detalle" rows="3" maxlength="2000" class="w-full border-gray-300 rounded-md shadow-sm text-base focus:ring-indigo-500 focus:border-indigo-500">{{ old('detalle') }}</textarea>
                            <x-input-error :messages="$errors->get('detalle')" class="mt-2" />
                        </div>
                        <div class="flex justify-end"><x-boton>Enviar</x-boton></div>
                    </form>

                    @if($tutorias->isNotEmpty())
                        <ul class="mt-5 border-t border-gray-200 divide-y divide-gray-200">
                            @foreach($tutorias as $tutoria)
                                <li class="py-3">
                                    <p class="text-base text-gray-900 [overflow-wrap:anywhere]">{{ $tutoria->tema }}</p>
                                    <p class="text-sm text-gray-600 whitespace-pre-line [overflow-wrap:anywhere]">{{ $tutoria->respuesta ?? 'Pendiente de respuesta' }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-tarjeta>
            </div>

            <div class="grid gap-6">
                <x-tarjeta :padding="false" class="px-6 pt-5 pb-2">
                    <h3 class="text-lg font-semibold text-gray-900">Manual y fichas de campo</h3>
                    @if($conManual)
                        <p class="mt-1 mb-2 text-sm text-gray-600">El manual explica cómo se responde y se calcula. La ficha se imprime para llevarla al sitio.</p>
                        <ul class="divide-y divide-gray-200">
                            @foreach($matrices as $clave => $entrada)
                                <x-fila-descarga :titulo="$entrada['nombre']">
                                    <x-boton :href="route('formacion.manual', $clave)" variante="secundario" tamano="compacto" :aria-label="'Manual de ' . $entrada['nombre']">Manual</x-boton>
                                    <x-boton :href="route('formacion.ficha', $clave)" variante="secundario" tamano="compacto" :aria-label="'Ficha de campo de ' . $entrada['nombre']">Ficha</x-boton>
                                </x-fila-descarga>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-2 pb-3 flex items-start gap-2 text-sm text-gray-600">
                            <x-icono nombre="candado" class="h-5 w-5 shrink-0 text-gray-400" />
                            <span>No está incluido en tu licencia. Explica cómo se responde y se calcula cada matriz, con fichas para imprimir y llevar al sitio.</span>
                        </p>
                    @endif
                </x-tarjeta>

                @if($documentos->isNotEmpty())
                    <x-tarjeta :padding="false" class="px-6 pt-5 pb-2">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Documentos</h3>
                        <ul class="divide-y divide-gray-200">
                            @foreach($documentos as $documento)
                                <x-fila-descarga :titulo="$documento->titulo" :detalle="$documento->peso()">
                                    <x-boton :href="route('formacion.documento', $documento)" variante="secundario" tamano="compacto" :aria-label="'Descargar ' . $documento->titulo">Descargar</x-boton>
                                </x-fila-descarga>
                            @endforeach
                        </ul>
                    </x-tarjeta>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
