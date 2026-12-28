@props(['organizacion'])

{{-- Lo contratado y lo usado. La ven el cliente y nuestro equipo. --}}
@php
    $licencia = $organizacion->licencia;
    $fuera    = collect(\App\Models\Licencia::herramientasDisponibles())->except([\App\Models\Licencia::PRODUCTO, \App\Models\Licencia::DOCUMENTACION])->reject(fn ($nombre, $clave) => $licencia->incluye($clave));
    $de       = fn (int $usadas, ?int $max) => $max === null ? "{$usadas}, sin límite" : "{$usadas} de {$max}";
@endphp

<div {{ $attributes }}>
    <p class="text-base {{ $licencia->vencida() ? 'text-red-700' : ($licencia->hito() !== null ? 'text-amber-800' : 'text-gray-900') }}">{{ $licencia->situacion() }}</p>
    <dl class="mt-4 flex flex-wrap gap-x-10 gap-y-3 text-sm">
        @foreach([
            'Plan'         => $licencia->plan,
            'Desde'        => $licencia->inicio->format('d/m/Y'),
            'Zonas'        => $de($organizacion->zonas()->count(), $licencia->max_zonas),
            'Personas'     => $de($organizacion->plazasOcupadas(), $licencia->max_personas),
            'Manual y fichas' => $licencia->incluye(\App\Models\Licencia::DOCUMENTACION) ? 'Incluidos' : 'No incluidos',
            'Producto'     => $licencia->incluye(\App\Models\Licencia::PRODUCTO) ? 'Incluido como piloto' : null,
        ] as $dato => $valor)
            @if(filled($valor))
                <div>
                    <dt class="text-gray-500">{{ $dato }}</dt>
                    <dd class="mt-0.5 text-gray-900 [overflow-wrap:anywhere]">{{ $valor }}</dd>
                </div>
            @endif
        @endforeach
    </dl>
    <p class="mt-4 text-sm text-gray-600">
        {{ $fuera->isEmpty() ? 'Diagnóstico completo.' : 'No incluye: ' . $fuera->join(', ') . '.' }}
    </p>
</div>
