<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('admin.dashboard')" a="Panel de administración" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">{{ $organizacion->nombre }}</h2>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />

        <div class="grid gap-6 xl:grid-cols-2 items-start">
            @if($organizacion->licencia)
                <x-tarjeta class="xl:col-span-2">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">Licencia</h3>
                    <x-datos-licencia :organizacion="$organizacion" />
                </x-tarjeta>
            @endif

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Datos</h3>
                <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    @foreach([
                        'Tipo'     => $organizacion->etiquetaTipo(),
                        'RUC'      => $organizacion->ruc,
                        'Contacto' => $organizacion->contacto_nombre,
                        'Correo'   => $organizacion->contacto_email,
                        'Teléfono' => $organizacion->contacto_telefono,
                        'Zonas'    => $organizacion->licencia ? null : $organizacion->zonas_count,
                        'Personas' => $organizacion->licencia ? null : $organizacion->usuarios_count,
                    ] as $dato => $valor)
                        @if(filled($valor))
                            <div>
                                <dt class="text-gray-500">{{ $dato }}</dt>
                                <dd class="mt-0.5 text-gray-900 [overflow-wrap:anywhere]">{{ $valor }}</dd>
                            </div>
                        @endif
                    @endforeach
                </dl>

                @if($actividad->isNotEmpty())
                    <details class="mt-5 border-t border-gray-200 pt-4">
                        <summary class="cursor-pointer text-sm text-indigo-700">Actividad reciente de las cuentas</summary>
                        <ul class="mt-2 divide-y divide-gray-200 text-sm">
                            @foreach($actividad as $hecho)
                                <li class="py-3">
                                    <p class="text-gray-900 [overflow-wrap:anywhere]">{{ $hecho->user?->name ?? ($hecho->user_id ? 'Soporte' : 'Cuenta eliminada') }} · {{ $hecho->texto }}</p>
                                    <p class="text-gray-600">{{ $hecho->created_at->timezone(config('turismo.zona_horaria'))->format('d/m/Y H:i') }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </x-tarjeta>

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Acceso de soporte</h3>

                @if($soporte)
                    <p class="text-base text-gray-700">Soporte puede ver tus zonas hasta el {{ $soporte->hasta->timezone(config('turismo.zona_horaria'))->format('d/m/Y H:i') }}. No puede cambiar nada.</p>
                    <form method="POST" action="{{ route('admin.soporte.cerrar') }}" class="mt-4">
                        @csrf @method('PATCH')
                        <x-boton variante="secundario">Cerrar el acceso</x-boton>
                    </form>
                @else
                    <p class="text-base text-gray-700">Si necesitas ayuda, deja que soporte vea tus zonas durante {{ \App\Models\AccesoSoporte::HORAS }} horas. No podrá cambiar nada.</p>
                    <form method="POST" action="{{ route('admin.soporte.abrir') }}" class="mt-4">
                        @csrf
                        <x-boton>Permitir el acceso</x-boton>
                    </form>
                @endif

                @if($accesos->isNotEmpty())
                    <details class="mt-5 border-t border-gray-200 pt-4">
                        <summary class="cursor-pointer text-sm text-indigo-700">Accesos anteriores</summary>
                        <ul class="mt-2 divide-y divide-gray-200 text-sm">
                            @foreach($accesos as $acceso)
                                <li class="py-3">
                                    <p class="text-gray-900">{{ $acceso->created_at->timezone(config('turismo.zona_horaria'))->format('d/m/Y H:i') }} · {{ $acceso->abiertoPor?->name ?? 'Cuenta eliminada' }}</p>
                                    <p class="text-gray-600">{{ $acceso->zonasVistas->isEmpty() ? 'Soporte no entró en ninguna zona.' : 'Zonas vistas: ' . $acceso->zonasVistas->pluck('nombre')->unique()->join(', ') }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </x-tarjeta>
        </div>
    </div>
</x-app-layout>
