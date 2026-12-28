@php $campo = 'w-full border-gray-300 rounded-md shadow-sm text-base'; @endphp

<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('plataforma.clientes.index')" a="Clientes" class="mb-3" />
        <div class="flex flex-wrap justify-between items-center gap-3">
            <h2 class="font-semibold text-2xl text-gray-900 leading-tight">{{ $cliente->nombre }}</h2>
            <div class="flex gap-2">
                <x-boton :href="route('plataforma.clientes.edit', $cliente)" variante="secundario">Editar</x-boton>
                <form method="POST" action="{{ route('plataforma.clientes.estado', $cliente) }}"
                      @if($cliente->activa)
                          data-confirmar="Nadie de este cliente podrá entrar hasta que lo reactives. No se borra ningún dato."
                          data-confirmar-titulo="¿Suspender a {{ $cliente->nombre }}?"
                          data-confirmar-boton="Suspender"
                      @endif>
                    @csrf @method('PATCH')
                    <input type="hidden" name="activa" value="{{ $cliente->activa ? 0 : 1 }}">
                    <x-boton variante="secundario" :class="$cliente->activa ? 'text-red-700' : ''">{{ $cliente->activa ? 'Suspender' : 'Reactivar' }}</x-boton>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />

        @unless($cliente->activa)
            <p class="mb-6 bg-red-50 border border-red-200 text-red-800 p-4 rounded-xl">Acceso suspendido: su gente no puede entrar.</p>
        @endunless

        <x-tarjeta :padding="false" class="mb-6 px-4 sm:px-6 py-4">
            <dl class="flex flex-wrap gap-x-10 gap-y-3 text-sm">
                @foreach([
                    'Tipo'     => $cliente->etiquetaTipo(),
                    'RUC'      => $cliente->ruc,
                    'Contacto' => $cliente->contacto_nombre,
                    'Correo'   => $cliente->contacto_email,
                    'Teléfono' => $cliente->contacto_telefono,
                    'Personas' => $cliente->usuarios_count,
                    'Soporte'  => $soporte ? 'Abierto hasta el ' . $soporte->hasta->timezone(config('turismo.zona_horaria'))->format('d/m/Y H:i') : 'Cerrado',
                ] as $dato => $valor)
                    @if(filled($valor))
                        <div>
                            <dt class="text-gray-500">{{ $dato }}</dt>
                            <dd class="mt-0.5 text-gray-900 [overflow-wrap:anywhere]">{{ $valor }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>
        </x-tarjeta>

        <div class="grid gap-6 xl:grid-cols-2 items-start">
            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Administradores</h3>

                @if($administradores->isEmpty())
                    <p class="text-sm text-gray-600">Nadie puede crear zonas ni usuarios hasta que añadas a alguien.</p>
                @else
                    <ul class="divide-y divide-gray-200">
                        @foreach($administradores as $admin)
                            <li class="py-3">
                                <p class="text-base text-gray-900">{{ $admin->name }}</p>
                                <p class="text-sm text-gray-600 [overflow-wrap:anywhere]">{{ $admin->email }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <details class="mt-4 border-t border-gray-200 pt-4" @if($administradores->isEmpty() || $errors->any()) open @endif>
                    <summary class="cursor-pointer text-sm text-indigo-700">Añadir administrador</summary>
                    <form method="POST" action="{{ route('plataforma.clientes.administrador', $cliente) }}" class="mt-4 grid sm:grid-cols-2 gap-x-6 gap-y-5">
                        @csrf
                        @foreach([
                            ['name', 'Nombre completo', 'text', 'name'],
                            ['email', 'Correo electrónico', 'email', 'off'],
                            ['password', 'Contraseña', 'password', 'new-password'],
                            ['password_confirmation', 'Repite la contraseña', 'password', 'new-password'],
                            ['telefono', 'Teléfono (opcional)', 'tel', 'off'],
                        ] as [$nombre, $etiqueta, $tipo, $autocompletar])
                            <div>
                                <label for="{{ $nombre }}" class="block text-sm text-gray-700 mb-2">{{ $etiqueta }}</label>
                                <input type="{{ $tipo }}" id="{{ $nombre }}" name="{{ $nombre }}" class="{{ $campo }}" autocomplete="{{ $autocompletar }}"
                                       @if($tipo !== 'password') value="{{ old($nombre) }}" @endif @required($nombre !== 'telefono')>
                                <x-input-error :messages="$errors->get($nombre)" class="mt-2" />
                            </div>
                        @endforeach
                        <div class="flex items-end justify-end"><x-boton>Añadir</x-boton></div>
                    </form>
                </details>
            </x-tarjeta>

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Avance de sus zonas</h3>

                @if($zonas->isEmpty())
                    <p class="text-sm text-gray-600">Todavía no ha creado ninguna zona.</p>
                @else
                    <ul class="divide-y divide-gray-200">
                        @foreach($zonas as $zona)
                            <li class="py-3 flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
                                <div class="min-w-0">
                                    @if($soporte)
                                        <a href="{{ route('operativo.zona.panel', $zona->id) }}" class="text-base text-indigo-700 hover:underline">{{ $zona->nombre }}</a>
                                    @else
                                        <p class="text-base text-gray-900">{{ $zona->nombre }}</p>
                                    @endif
                                    <p class="text-sm text-gray-600">{{ $zona->jefe?->name ?? 'Sin jefe' }}</p>
                                </div>
                                <p class="text-sm text-gray-700">
                                    Diagnóstico {{ $progreso[$zona->id]['hechas'] }} / {{ $progreso[$zona->id]['total'] }}
                                    · Producto {{ $producto[$zona->id]['hechas'] }} / {{ $producto[$zona->id]['total'] }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                    @unless($soporte)
                        <p class="mt-3 text-sm text-gray-500">Para ver las respuestas, el cliente tiene que abrir el acceso de soporte.</p>
                    @endunless
                @endif
            </x-tarjeta>
        </div>
    </div>
</x-app-layout>
