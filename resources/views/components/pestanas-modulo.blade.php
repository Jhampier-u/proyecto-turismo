@props(['zona', 'activo', 'progreso'])

{{-- Los módulos de una zona. $progreso va por clave de Registro::MODULOS. --}}
<nav aria-label="Módulos de la zona" class="border-b border-gray-200 mb-6 flex gap-6 overflow-x-auto">
    @foreach(\App\Matrices\Registro::MODULOS as $clave => $modulo)
        <a href="{{ route($modulo['ruta'], $zona->id) }}"
           @if($clave === $activo) aria-current="page" @endif
           class="pb-3 border-b-2 text-lg whitespace-nowrap {{ $clave === $activo ? 'border-indigo-600 text-indigo-700 font-medium' : 'border-transparent text-gray-600 hover:text-gray-900 hover:border-gray-300' }}">
            {{ $modulo['nombre'] }}
            <span class="ml-1 text-sm font-normal text-gray-500">{{ $progreso[$clave]['hechas'] }} de {{ $progreso[$clave]['total'] }}</span>
        </a>
    @endforeach
</nav>
