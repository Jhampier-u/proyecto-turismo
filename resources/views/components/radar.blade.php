@props(['barras'])

{{--
    Gráfico radial de las categorías de un resultado, dibujado en el servidor.
    Los vértices van numerados y no con el nombre: hay categorías de setenta
    letras. Es decorativo para un lector de pantalla: las barras de al lado
    dicen lo mismo con texto y llevan los mismos números.
--}}
@php
    $n      = count($barras);
    $centro = 100;
    $radio  = 78;

    $punto = function (int $i, float $proporcion) use ($n, $centro, $radio) {
        $angulo = -M_PI / 2 + 2 * M_PI * $i / $n;

        return round($centro + cos($angulo) * $radio * $proporcion, 1)
            . ',' . round($centro + sin($angulo) * $radio * $proporcion, 1);
    };
    $poligono = fn(callable $proporcion) => implode(' ', array_map(fn($i) => $punto($i, $proporcion($i)), range(0, $n - 1)));
@endphp

<svg viewBox="0 0 200 200" aria-hidden="true" data-radar {{ $attributes->merge(['class' => 'w-full max-w-xs mx-auto']) }}>
    @foreach([0.25, 0.5, 0.75, 1] as $anillo)
        <polygon points="{{ $poligono(fn() => $anillo) }}" class="fill-none stroke-gray-200" stroke-width="1" />
    @endforeach

    @for($i = 0; $i < $n; $i++)
        @php
            [$x, $y]   = explode(',', $punto($i, 1));
            [$tx, $ty] = explode(',', $punto($i, 1.14));
        @endphp
        <line x1="{{ $centro }}" y1="{{ $centro }}" x2="{{ $x }}" y2="{{ $y }}" class="stroke-gray-200" stroke-width="1" />
        <text x="{{ $tx }}" y="{{ $ty }}" text-anchor="middle" dominant-baseline="central" font-size="9" class="fill-gray-600">{{ $i + 1 }}</text>
    @endfor

    <polygon points="{{ $poligono(fn($i) => $barras[$i]['proporcion']) }}"
             class="fill-indigo-500/20 stroke-indigo-600" stroke-width="2" stroke-linejoin="round" />
</svg>
