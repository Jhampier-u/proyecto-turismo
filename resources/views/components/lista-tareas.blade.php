@props(['tareas', 'conPersona' => false])

{{-- $tareas viene de Tareas::conEstado(). --}}
<ul class="divide-y divide-gray-200">
    @foreach($tareas as ['tarea' => $tarea, 'nombre' => $nombre, 'estado' => $estado, 'url' => $url])
        <li class="py-4 flex flex-wrap items-center gap-x-6 gap-y-3">
            <div class="flex-1 basis-52 min-w-0">
                <p class="text-sm text-gray-600">{{ $tarea->zona->nombre }}{{ $conPersona ? ", {$tarea->user->name}" : '' }}</p>
                <p class="text-base font-medium text-gray-900">{{ $nombre }}</p>
                <p class="mt-0.5 text-sm {{ $estado === 'pendiente' && $tarea->atrasada() ? 'text-red-700' : 'text-gray-600' }}">
                    {{ match ($estado) { 'hecha' => 'Validada', 'pedida' => 'Esperando la validación', default => $tarea->plazo() } }}
                </p>
                @if($tarea->nota && $estado !== 'hecha' && ! $conPersona)
                    <p class="mt-1 max-w-prose text-sm text-gray-700 whitespace-pre-line [overflow-wrap:anywhere]">«{{ $tarea->nota }}»</p>
                @endif
            </div>
            <x-boton :href="$url" variante="secundario" tamano="compacto" class="min-w-[5.5rem]" aria-label="Abrir {{ $nombre }}, en {{ $tarea->zona->nombre }}">Abrir</x-boton>
        </li>
    @endforeach
</ul>
