<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Ficha de {{ $zona->nombre }}</title>
{{-- CSS en línea y tablas: dompdf no admite flex ni grid.
     La familia hay que declararla: sin ella dompdf toma «serif» (Times, sin
     «—» ni «·»), y su defaultFont no lo evita. Es la única vista con
     font-family, y TipografiaUnicaTest la admite solo con DejaVu Sans: el
     PDF no pasa por el navegador ni puede usar Inter. --}}
<style>
    @page { margin: 22mm 18mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #111827; }
    h1 { font-size: 18pt; margin: 0 0 4pt; }
    h2 { font-size: 13pt; margin: 16pt 0 6pt; border-bottom: 1px solid #d1d5db; padding-bottom: 3pt; }
    .sub { color: #6b7280; font-size: 9pt; }
    table { width: 100%; border-collapse: collapse; margin-top: 4pt; }
    th, td { border: 1px solid #d1d5db; padding: 4pt 6pt; text-align: left; vertical-align: top; }
    th { background: #f3f4f6; font-size: 9pt; }
    .tono { padding: 1pt 6pt; border-radius: 8pt; font-weight: bold; }
    .bueno { background: #dcfce7; color: #166534; }
    .medio { background: #fef3c7; color: #92400e; }
    .bajo  { background: #fee2e2; color: #991b1b; }
    .neutro{ background: #f3f4f6; color: #374151; }
    .salto { page-break-before: always; }
    .grafico { margin-top: 6pt; }
    /* Cada sección entera en una página si cabe; si no (una tabla larga), se
       parte la tabla, nunca una fila, y <thead> repite las columnas. */
    .seccion { page-break-inside: avoid; }
    h2 { page-break-after: avoid; }
    tr { page-break-inside: avoid; }
    .num { white-space: nowrap; }
    table.sinborde { margin-top: 0; }
    table.sinborde td { border: none; padding: 2pt 4pt; vertical-align: middle; }
    .muestra { display: inline-block; width: 9pt; height: 9pt; border: 1px solid #9ca3af; margin-right: 3pt; }
    .leyenda td { font-size: 8.5pt; }
</style>
</head>
<body>

<h1>{{ $zona->nombre }}</h1>
<p class="sub">Ficha generada el {{ $generada->format('d/m/Y H:i') }}</p>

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
