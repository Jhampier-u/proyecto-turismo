@props(['curso'])

{{-- Cuándo, dónde y cuánto dura. La ven el cliente y nuestro equipo. --}}
<div {{ $attributes }}>
    @if($curso->descripcion)<p class="mb-4 max-w-prose text-base text-gray-700 whitespace-pre-line [overflow-wrap:anywhere]">{{ $curso->descripcion }}</p>@endif
    <dl class="flex flex-wrap gap-x-10 gap-y-3 text-sm">
        <div><dt class="text-gray-500">Modalidad</dt><dd class="mt-0.5 text-gray-900">{{ $curso->etiquetaModalidad() }}</dd></div>
        <div><dt class="text-gray-500">Duración</dt><dd class="mt-0.5 text-gray-900">{{ $curso->horas }} {{ $curso->horas === 1 ? 'hora' : 'horas' }}</dd></div>
        <div><dt class="text-gray-500">Para el certificado</dt><dd class="mt-0.5 text-gray-900">{{ $curso->asistencia_minima }} % de asistencia</dd></div>
        @if($curso->lugar)
            <div class="min-w-0">
                <dt class="text-gray-500">{{ $curso->modalidad === 'linea' ? 'Enlace' : 'Lugar' }}</dt>
                <dd class="mt-0.5 text-gray-900 [overflow-wrap:anywhere]">
                    @if($curso->lugarEsEnlace())
                        <a href="{{ $curso->lugar }}" target="_blank" rel="noopener noreferrer" class="text-indigo-700 hover:underline">{{ $curso->lugar }}</a>
                    @else{{ $curso->lugar }}@endif
                </dd>
            </div>
        @endif
        <div>
            <dt class="text-gray-500">{{ $curso->sesiones->count() === 1 ? 'Fecha' : 'Sesiones' }}</dt>
            @foreach($curso->sesiones as $sesion)<dd class="mt-0.5 text-gray-900">{{ $sesion->texto() }}</dd>@endforeach
        </div>
    </dl>
</div>
