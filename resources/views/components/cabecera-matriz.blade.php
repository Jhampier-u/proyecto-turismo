@props(['zona', 'clave' => null, 'nombre' => null, 'apartado' => null, 'evaluacion' => null, 'estado' => null])

{{-- El título de toda pantalla de una matriz: qué matriz y qué parte de ella. La
     zona la dicen las migas, justo encima. El nombre sale de Registro, como en
     el panel, las migas y la ficha; una matriz de Producto pasa :nombre.
     Al lado va el estado: de :evaluacion, o de :estado en las listas (actores,
     sitios), que no tienen evaluación. El slot son las acciones de la derecha. --}}
<div class="flex flex-wrap items-center gap-x-4 gap-y-2">
    <h2 class="font-semibold text-2xl text-gray-900 leading-tight">
        {{ $nombre ?? \App\Matrices\Registro::ENTRADAS[$clave]['nombre'] }}{{ $apartado ? " · {$apartado}" : '' }}
    </h2>

    @if($evaluacion)
        <x-franja-matriz :evaluacion="$evaluacion" class="flex-1 basis-56" />
    @elseif($estado)
        <x-badge :estado="$estado" />
    @endif

    @if($slot->isNotEmpty())
        <div class="sm:ml-auto flex gap-2 items-center flex-wrap">{{ $slot }}</div>
    @endif
</div>
