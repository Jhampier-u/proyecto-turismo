<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('plataforma.inicio')" a="Inicio" class="mb-3" />
        <div class="flex justify-between items-center gap-4">
            <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Formación</h2>
            <x-boton :href="route('plataforma.cursos.create')">+ Nuevo curso</x-boton>
        </div>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />

        <div class="grid gap-6 items-start lg:grid-cols-2">
            <x-tarjeta :padding="false" class="px-6 pt-5 pb-3 lg:col-span-2">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Cursos</h3>
                @if($cursos->isEmpty())
                    <p class="pb-2 text-sm text-gray-600">Todavía no hay cursos.</p>
                @else
                    <ul class="divide-y divide-gray-200">
                        @foreach($cursos as $curso)
                            <x-fila-descarga :titulo="$curso->titulo" :detalle="$curso->organizacion->nombre . '. ' . $curso->fechas()">
                                <span class="self-center text-sm text-gray-600">{{ $curso->inscritos_count === 1 ? '1 persona' : $curso->inscritos_count . ' personas' }}{{ $curso->certificados_count ? ', ' . ($curso->certificados_count === 1 ? '1 certificado' : $curso->certificados_count . ' certificados') : '' }}</span>
                                <x-boton :href="route('plataforma.cursos.show', $curso)" variante="secundario" tamano="compacto" :aria-label="'Abrir ' . $curso->titulo">Abrir</x-boton>
                            </x-fila-descarga>
                        @endforeach
                    </ul>
                    <div class="mt-3">{{ $cursos->links() }}</div>
                @endif
            </x-tarjeta>

            <x-tarjeta :padding="false" class="px-6 pt-5 pb-3">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Tutorías por responder</h3>
                @if($tutorias->isEmpty())
                    <p class="pb-2 text-sm text-gray-600">No hay ninguna pendiente.</p>
                @else
                    <ul class="divide-y divide-gray-200">
                        @foreach($tutorias as $tutoria)
                            @php $bolsa = $errors->getBag("tutoria{$tutoria->id}"); @endphp
                            <li class="py-4">
                                <p class="text-base text-gray-900 [overflow-wrap:anywhere]">{{ $tutoria->tema }}</p>
                                @if($tutoria->detalle)<p class="mt-1 text-sm text-gray-700 whitespace-pre-line [overflow-wrap:anywhere]">{{ $tutoria->detalle }}</p>@endif
                                <p class="mt-1 text-sm text-gray-600 [overflow-wrap:anywhere]">{{ $tutoria->user->name }}, {{ $tutoria->organizacion->nombre }}, {{ $tutoria->created_at->diffForHumans() }}. {{ $tutoria->user->email }}</p>
                                <form method="POST" action="{{ route('plataforma.tutorias.atender', $tutoria) }}" class="mt-3">
                                    @csrf @method('PATCH')
                                    <label for="respuesta-{{ $tutoria->id }}" class="sr-only">Respuesta a {{ $tutoria->tema }}</label>
                                    <textarea id="respuesta-{{ $tutoria->id }}" name="respuesta" rows="2" maxlength="2000" required placeholder="Tu respuesta"
                                              class="w-full border-gray-300 rounded-md shadow-sm text-base focus:ring-indigo-500 focus:border-indigo-500">{{ $bolsa->isNotEmpty() ? old('respuesta') : '' }}</textarea>
                                    <x-input-error :messages="$bolsa->get('respuesta')" class="mt-2" />
                                    <div class="mt-2 flex justify-end"><x-boton tamano="compacto">Responder</x-boton></div>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-tarjeta>

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900">Documentos para los clientes</h3>
                <p class="mt-1 text-sm text-gray-600">Los manuales y las fichas de campo ya se generan solos.</p>
                @if($documentos->isNotEmpty())
                    <ul class="mt-2 divide-y divide-gray-200">
                        @foreach($documentos as $documento)
                            <x-fila-descarga :titulo="$documento->titulo" :detalle="$documento->peso() . ($documento->con_manual ? '. Solo con el manual' : '. Para todos')">
                                <x-boton :href="route('formacion.documento', $documento)" variante="secundario" tamano="compacto" :aria-label="'Descargar ' . $documento->titulo">Descargar</x-boton>
                                <x-borrar-documento :documento="$documento" />
                            </x-fila-descarga>
                        @endforeach
                    </ul>
                @endif
                <x-subir-documento class="mt-4 border-t border-gray-200 pt-4" />
            </x-tarjeta>

            <x-tarjeta :padding="false" class="px-6 pt-5 pb-2 lg:col-span-2">
                <details>
                    <summary class="cursor-pointer pb-3 text-lg font-semibold text-gray-900">Manuales y fichas de campo</summary>
                    <ul class="divide-y divide-gray-200">
                        @foreach(\App\Servicios\Manual::matrices() as $clave => $entrada)
                            <x-fila-descarga :titulo="$entrada['nombre']">
                                <x-boton :href="route('formacion.manual', $clave)" variante="secundario" tamano="compacto" :aria-label="'Manual de ' . $entrada['nombre']">Manual</x-boton>
                                <x-boton :href="route('formacion.ficha', $clave)" variante="secundario" tamano="compacto" :aria-label="'Ficha de campo de ' . $entrada['nombre']">Ficha</x-boton>
                            </x-fila-descarga>
                        @endforeach
                    </ul>
                </details>
            </x-tarjeta>
        </div>
    </div>
</x-app-layout>
