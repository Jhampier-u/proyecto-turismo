@php $filasEnBlanco = $m['clave'] === 'frecuentacion' ? 15 : 0; $aMano = $m['clave'] === 'inventario'; @endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Ficha de campo: {{ $m['nombre'] }}</title>
@include('operativo.zona.ficha-estilos')
<style>
    .casilla { display: inline-block; width: 10pt; height: 10pt; border: 1px solid #374151; margin-right: 3pt; }
    .opcion { margin-right: 10pt; white-space: nowrap; }
</style>
</head>
<body>

<h1>{{ $m['nombre'] }}</h1>
<p class="sub">Ficha de campo. {{ implode(' ', $m['responder']) }}</p>

<table>
    <tr><th style="width: 14%">Zona</th><td style="width: 46%">&nbsp;</td><th style="width: 12%">Fecha</th><td>&nbsp;</td></tr>
    <tr><th>Responsable</th><td>&nbsp;</td><th>Sitio</th><td>&nbsp;</td></tr>
    @if($m['clave'] === 'involucrados')
        <tr><th>Actor</th><td>&nbsp;</td><th>Tiene</th><td>
            @foreach(['Poder', 'Legitimidad', 'Urgencia'] as $atributo)<div><span class="casilla"></span>{{ $atributo }}</div>@endforeach
        </td></tr>
    @endif
</table>

@if($m['escala'])
    <p class="sub">@foreach($m['escala'] as $valor => $texto){{ $valor }}: {{ $texto }}@if(! $loop->last) · @endif @endforeach</p>
@endif

@if($filasEnBlanco)
    <table>
        <tr><th style="width: 40%">Superficie Territorial (ST) de la zona</th><td>&nbsp;</td></tr>
    </table>
    <table>
        <thead><tr><th style="width: 45%">Sitio</th><th style="width: 20%">DET</th><th>Observaciones</th></tr></thead>
        @for($i = 0; $i < $filasEnBlanco; $i++)
            <tr><td style="height: 20pt">&nbsp;</td><td></td><td></td></tr>
        @endfor
    </table>
@else
    {{-- Un bloque corto no se parte: su encabezado se quedaba solo al pie. --}}
    @foreach($m['bloques'] as $bloque)
        <table @if(count($bloque['criterios']) <= 3) class="seccion" @endif>
            <thead><tr><th style="width: 28%">{{ $bloque['nombre'] }}</th><th>Respuesta</th>@unless($aMano)<th style="width: 22%">Observaciones</th>@endunless</tr></thead>
            @foreach($bloque['criterios'] as $criterio)
                <tr>
                    <td @if($aMano) style="height: 46pt" @endif>{{ $criterio['nombre'] }}@if($criterio['fuente'])<br><span class="sub">Fuente: {{ $criterio['fuente'] }}</span>@endif</td>
                    <td>
                        {{-- Con frase propia se imprime entera: en el sitio no se lleva el manual. --}}
                        @foreach($criterio['niveles'] as $valor => $texto)
                            <div><span class="casilla"></span>{{ $valor }}: {{ $texto }}</div>
                        @endforeach
                        @if(! $criterio['niveles'])
                            @foreach($m['escala'] as $valor => $texto)
                                <span class="opcion"><span class="casilla"></span>{{ $valor }}</span>
                            @endforeach
                        @endif
                    </td>
                    @unless($aMano)<td></td>@endunless
                </tr>
            @endforeach
        </table>
    @endforeach
@endif

@if($m['autoria'])<p class="sub">{{ $m['autoria'] }}</p>@endif

</body>
</html>
