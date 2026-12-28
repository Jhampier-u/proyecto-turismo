<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Ficha de {{ $zona->nombre }}</title>
@include('operativo.zona.ficha-estilos')
</head>
<body>

<h1>{{ $zona->nombre }}</h1>
<p class="sub">Ficha generada el {{ $generada->timezone(config('turismo.zona_horaria'))->format('d/m/Y H:i') }}</p>

<table>
    <tr><th style="width: 28%">Lugar</th><td>{{ $zona->lugar->nombre }}@if($zona->lugar->provincia), {{ $zona->lugar->provincia->nombre }}@endif</td></tr>
    <tr><th>Jefe de zona</th><td>{{ $zona->jefe->name ?? 'Sin asignar' }}</td></tr>
    <tr><th>Equipo</th><td>{{ $zona->equipo->isNotEmpty() ? $zona->equipo->pluck('name')->join(', ') : 'Sin equipo asignado' }}</td></tr>
    @if($zona->descripcion)
        <tr><th>Descripción</th><td>{{ $zona->descripcion }}</td></tr>
    @endif
</table>

<h2>Diagnóstico</h2>
<table>
    <thead>
        <tr><th style="width: 34%">Matriz</th><th style="width: 26%">Resultado</th><th>Lectura</th></tr>
    </thead>
    @foreach($veredictos as $clave => $v)
        <tr>
            <td>{{ \App\Matrices\Registro::ENTRADAS[$clave]['nombre'] }}</td>
            <td class="num">{{ $v ? $v->cifra : 'pendiente' }}</td>
            <td>@if($v && $v->lectura)<span class="tono {{ $v->tono }}">{{ $v->lectura }}</span>@endif</td>
        </tr>
    @endforeach
</table>

@foreach($secciones as $i => $s)
    @php($grafico = $graficos[$s['clave']] ?? null)
    {{-- <h2> sin atributos: FichaZonaTest lo busca tal cual. --}}
    <div class="seccion @if($i === 0) salto @endif">
        <h2>{{ $s['nombre'] }}</h2>
        <p><strong>{{ $s['veredicto']->cifra }}</strong>
            @if($s['veredicto']->lectura) — <span class="tono {{ $s['veredicto']->tono }}">{{ $s['veredicto']->lectura }}</span>@endif
        </p>

        @if($grafico && isset($grafico['bandas']))
            {{-- Medidor: escala 0–3 y las tres franjas, en texto HTML (el
                 motor SVG de dompdf dibuja mal el texto). --}}
            <div class="grafico">
                <img src="{{ $grafico['uri'] }}" alt="" style="width: 300px">
                <table class="sinborde" style="width: 300px">
                    <tr><td style="padding-left: 0">0</td><td style="text-align: right; padding-right: 0">3</td></tr>
                </table>
                <table class="sinborde leyenda" style="width: auto">
                    <tr>
                        @foreach($grafico['bandas'] as $banda)
                            <td class="num"><span class="muestra" style="background: {{ $banda['color'] }}"></span>{{ $banda['texto'] }}</td>
                        @endforeach
                    </tr>
                </table>
            </div>
        @elseif($grafico)
            {{-- Plano a la izquierda; a la derecha, la leyenda en la misma
                 disposición que sus esquinas, con el cuadrante de la zona en
                 negrita. --}}
            <table class="sinborde grafico">
                <tr>
                    <td style="width: 160pt"><img src="{{ $grafico['uri'] }}" alt="" style="width: 150pt"></td>
                    <td>
                        <table class="sinborde leyenda">
                            @foreach([['arriba_izquierda', 'arriba_derecha'], ['abajo_izquierda', 'abajo_derecha']] as $fila)
                                <tr>
                                    @foreach($fila as $esquina)
                                        @php($c = $grafico['leyenda'][$esquina])
                                        <td style="width: 50%"><span class="muestra" style="background: {{ $c['color'] }}"></span>@if($c['actual'])<strong>{{ $c['nombre'] }}</strong>@else{{ $c['nombre'] }}@endif</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr><td colspan="2" class="sub">{{ $grafico['ejes'] }}</td></tr>
                        </table>
                    </td>
                </tr>
            </table>
        @endif

        <table>
            <thead>
                <tr>@foreach($s['columnas'] as $col)<th>{{ $col }}</th>@endforeach</tr>
            </thead>
            @foreach($s['filas'] as $fila)
                <tr>@foreach($fila as $celda)<td @if(! $loop->first) class="num" @endif>{{ $celda }}</td>@endforeach</tr>
            @endforeach
        </table>
    </div>
@endforeach

@if($pendientes)
    <h2>Pendientes</h2>
    <p>Sin validar todavía: {{ implode(', ', $pendientes) }}.</p>
@endif

<h2>Inventario de recursos</h2>
@if($zona->inventarios->isEmpty())
    <p class="sub">Sin recursos registrados.</p>
@else
    <table>
        <thead>
            <tr><th>Recurso</th><th>Categoría</th><th>Estado de conservación</th></tr>
        </thead>
        @foreach($zona->inventarios as $r)
            <tr>
                <td>{{ $r->nombre_recurso }}</td>
                <td>@if($r->categoria?->padre){{ $r->categoria->padre->nombre }} · @endif{{ $r->categoria->nombre ?? '—' }}</td>
                <td>{{ $r->estado_conservacion ?? '—' }}</td>
            </tr>
        @endforeach
    </table>
@endif

</body>
</html>
