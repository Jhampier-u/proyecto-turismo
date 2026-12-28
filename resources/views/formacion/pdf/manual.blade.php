<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Manual: {{ $m['nombre'] }}</title>
@include('operativo.zona.ficha-estilos')
</head>
<body>

<h1>{{ $m['nombre'] }}</h1>
<p>{{ $m['sirve'] }}</p>
@if($m['autoria'])<p class="sub">{{ $m['autoria'] }}</p>@endif

<h2>Cómo se responde</h2>
<ul>
    @foreach($m['responder'] as $frase)<li>{{ $frase }}</li>@endforeach
</ul>
@if($m['escala'])
    <table style="width: 50%">
        <tr><th>Valor</th><th>Significa</th></tr>
        @foreach($m['escala'] as $valor => $texto)
            <tr><td>{{ $valor }}</td><td>{{ $texto }}</td></tr>
        @endforeach
    </table>
@endif

@if($m['calculo'])
    <h2>Cómo se calcula</h2>
    <ul>
        @foreach($m['calculo'] as $frase)<li>{{ $frase }}</li>@endforeach
    </ul>
@endif

@if($m['lectura'])
    {{-- Sin .seccion: la de Paisaje es larga y saltaba entera a otra hoja. --}}
    <div>
        <h2>Cómo se lee</h2>
        <table>
            @foreach($m['lectura'] as $rango => $texto)
                <tr><th style="width: 32%">{{ $rango }}</th><td>{{ $texto }}</td></tr>
            @endforeach
        </table>
    </div>
@endif

@if($m['terminos'])
    <div class="seccion">
        <h2>Términos</h2>
        <table>
            @foreach($m['terminos'] as $termino => $texto)
                <tr><th style="width: 22%">{{ $termino }}</th><td>{{ $texto }}</td></tr>
            @endforeach
        </table>
    </div>
@endif

<h2>Criterios</h2>
{{-- Un bloque corto no se parte: su encabezado se quedaba solo al pie. --}}
@foreach($m['bloques'] as $bloque)
    <table @if(count($bloque['criterios']) <= 3) class="seccion" @endif>
        <thead><tr><th colspan="2">{{ $bloque['nombre'] }}@if($bloque['peso']) — peso {{ $bloque['peso'] }}@endif</th></tr></thead>
        @foreach($bloque['criterios'] as $criterio)
            <tr>
                <td style="width: 34%" @if(! $criterio['niveles']) colspan="2" @endif>
                    {{ $criterio['nombre'] }}
                    @if($criterio['peso'])<br><span class="sub">Peso {{ $criterio['peso'] }}</span>@endif
                </td>
                @if($criterio['niveles'])
                    <td>
                        @foreach($criterio['niveles'] as $valor => $texto)
                            <div>{{ $valor }}: {{ $texto }}</div>
                        @endforeach
                        @if($criterio['fuente'])<div class="sub">Fuente: {{ $criterio['fuente'] }}</div>@endif
                    </td>
                @endif
            </tr>
        @endforeach
    </table>
@endforeach

</body>
</html>
