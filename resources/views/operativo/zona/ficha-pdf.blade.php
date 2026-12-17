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
    <tr><th>Matriz</th><th>Resultado</th><th>Lectura</th></tr>
    @foreach($veredictos as $clave => $v)
        <tr>
            <td>{{ \App\Matrices\Registro::ENTRADAS[$clave]['nombre'] }}</td>
            <td>{{ $v ? $v->cifra : 'pendiente' }}</td>
            <td>@if($v && $v->lectura)<span class="tono {{ $v->tono }}">{{ $v->lectura }}</span>@endif</td>
        </tr>
    @endforeach
</table>

@foreach($secciones as $i => $s)
    {{-- <h2> sin atributos: FichaZonaTest lo busca tal cual. --}}
    <div @if($i === 0) class="salto" @endif>
        <h2>{{ $s['nombre'] }}</h2>
        <p><strong>{{ $s['veredicto']->cifra }}</strong>
            @if($s['veredicto']->lectura) — <span class="tono {{ $s['veredicto']->tono }}">{{ $s['veredicto']->lectura }}</span>@endif
        </p>

        @if($graficos[$s['clave']] ?? null)
            <div class="grafico"><img src="{{ $graficos[$s['clave']] }}" alt=""></div>
        @endif

        <table>
            <tr>@foreach($s['columnas'] as $col)<th>{{ $col }}</th>@endforeach</tr>
            @foreach($s['filas'] as $fila)
                <tr>@foreach($fila as $celda)<td>{{ $celda }}</td>@endforeach</tr>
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
        <tr><th>Recurso</th><th>Categoría</th><th>Estado de conservación</th></tr>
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
