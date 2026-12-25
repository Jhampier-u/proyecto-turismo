@props(['zona', 'clave' => null, 'nombre' => null, 'apartado' => null])

{{-- El título de toda pantalla de una matriz: qué matriz, qué parte de ella y,
     debajo, de qué zona. El nombre sale de Registro, como en el panel, las
     migas y la ficha; una matriz de Producto pasa :nombre. El slot son las acciones de la derecha. --}}
<div class="flex justify-between items-center flex-wrap gap-3">
    <div>
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $nombre ?? \App\Matrices\Registro::ENTRADAS[$clave]['nombre'] }}{{ $apartado ? " · {$apartado}" : '' }}
        </h2>
        <p class="mt-0.5 text-sm text-gray-500">{{ $zona->nombre }}</p>
    </div>

    @if($slot->isNotEmpty())
        <div class="flex gap-2 items-center flex-wrap">{{ $slot }}</div>
    @endif
</div>
