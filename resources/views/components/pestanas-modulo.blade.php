@props(['zona', 'activo', 'progreso'])

{{-- Los módulos de una zona. $progreso va por clave de Registro::MODULOS.
     Son tarjetas, y no pestañas de texto, para que no se confundan con las de
     Formulario y Resultados de cada matriz. --}}
<nav aria-label="Módulos de la zona" class="grid grid-cols-2 gap-3 sm:gap-4 mb-6">
    @foreach(\App\Matrices\Registro::MODULOS as $clave => $modulo)
        @php
            $actual = $clave === $activo;
            ['hechas' => $hechas, 'total' => $total] = $progreso[$clave];
        @endphp
        @if($clave === \App\Models\Licencia::PRODUCTO && ! $zona->incluye($clave))
            <div class="flex items-center gap-3 rounded-xl border border-dashed border-gray-300 p-3 sm:p-4 text-gray-500">
                <x-icono nombre="candado" class="w-5 h-5 shrink-0" />
                <span class="min-w-0">
                    <span class="block text-base sm:text-lg font-semibold leading-tight">{{ $modulo['nombre'] }}</span>
                    <span class="block text-sm">En desarrollo</span>
                </span>
            </div>
            @continue
        @endif
        <a href="{{ route($modulo['ruta'], $zona->id) }}"
           @if($actual) aria-current="page" @endif
           class="flex flex-col rounded-xl border p-3 sm:p-4 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 {{ $actual ? 'border-indigo-600 ring-1 ring-indigo-600 bg-white shadow-sm' : 'border-gray-200 bg-gray-50 hover:bg-white hover:border-gray-400' }}">
            <span class="flex items-center gap-3">
                <span class="hidden sm:flex shrink-0 w-10 h-10 items-center justify-center rounded-lg {{ $actual ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-600' }}">
                    <x-icono :nombre="$modulo['icono']" class="w-5 h-5" />
                </span>
                <span class="min-w-0">
                    <span class="block text-base sm:text-lg font-semibold leading-tight {{ $actual ? 'text-indigo-700' : 'text-gray-800' }}">{{ $modulo['nombre'] }}</span>
                    <span class="hidden md:block text-sm text-gray-600">{{ $modulo['descripcion'] }}</span>
                </span>
            </span>
            <span class="mt-auto pt-3">
                <span class="block h-1.5 bg-gray-200 rounded-full overflow-hidden" aria-hidden="true">
                    <span class="block h-full bg-green-500 rounded-full" style="width: {{ $total > 0 ? round($hechas / $total * 100) : 0 }}%"></span>
                </span>
                <span class="block mt-1.5 text-sm text-gray-600">{{ $hechas }} de {{ $total }}<span class="sr-only"> matrices validadas</span></span>
            </span>
        </a>
    @endforeach
</nav>
