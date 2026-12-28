@props(['invitaciones', 'conRol' => false, 'conCliente' => false])

@if($invitaciones->isNotEmpty())
    <div {{ $attributes }}>
        <p class="text-sm text-gray-500">Invitaciones pendientes</p>
        <ul class="divide-y divide-gray-200">
            @foreach($invitaciones as $invitacion)
                <li class="py-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                    <div class="min-w-0">
                        <p class="text-base text-gray-900 [overflow-wrap:anywhere]">{{ $invitacion->email }}</p>
                        <p class="text-sm {{ $invitacion->caducada() ? 'text-red-700' : 'text-gray-600' }}">
                            {{ collect([
                                $conCliente ? $invitacion->organizacion->nombre : null,
                                $conRol ? $invitacion->role->etiqueta() : null,
                                $conRol ? $invitacion->zona?->nombre : null,
                                $invitacion->caducada() ? 'Caducada' : 'Vale hasta el ' . $invitacion->expira_at->timezone(config('turismo.zona_horaria'))->format('d/m/Y H:i'),
                            ])->filter()->join(' · ') }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <form method="POST" action="{{ route('invitaciones.reenviar', $invitacion) }}">
                            @csrf
                            <x-boton variante="secundario" tamano="compacto">Reenviar</x-boton>
                        </form>
                        <form method="POST" action="{{ route('invitaciones.anular', $invitacion) }}"
                              data-confirmar="El enlace dejará de servir. Puedes volver a invitar cuando quieras."
                              data-confirmar-titulo="¿Anular la invitación de {{ $invitacion->email }}?"
                              data-confirmar-boton="Anular">
                            @csrf @method('PATCH')
                            <x-boton variante="secundario" tamano="compacto">Anular</x-boton>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endif
