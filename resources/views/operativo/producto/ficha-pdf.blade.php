<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Producto de {{ $zona->nombre }}</title>
@include('operativo.zona.ficha-estilos')
</head>
<body>

<h1>{{ $zona->nombre }}</h1>
<p class="sub">Módulo Producto · Ficha generada el {{ $generada->timezone(config('turismo.zona_horaria'))->format('d/m/Y H:i') }}</p>

<table>
    <tr><th style="width: 28%">Lugar</th><td>{{ $zona->lugar->nombre }}@if($zona->lugar->provincia), {{ $zona->lugar->provincia->nombre }}@endif</td></tr>
    <tr><th>Jefe de zona</th><td>{{ $zona->jefe->name ?? 'Sin asignar' }}</td></tr>
    <tr><th>Equipo</th><td>{{ $zona->equipo->isNotEmpty() ? $zona->equipo->pluck('name')->join(', ') : 'Sin equipo asignado' }}</td></tr>
</table>

<h2>Resumen</h2>
@if($resumen === [])
    <p>Todavía no hay ninguna matriz validada.</p>
@else
<table>
    <thead>
        <tr><th style="width: 38%">Matriz</th><th style="width: 32%">Resultado</th><th>Lectura</th></tr>
    </thead>
    @foreach($resumen as $r)
        <tr>
            <td>{{ $r['nombre'] }}</td>
            <td>{{ $r['veredicto']->cifra }}</td>
            <td>@if($r['veredicto']->lectura)<span class="tono {{ $r['veredicto']->tono }}">{{ $r['veredicto']->lectura }}</span>@endif</td>
        </tr>
    @endforeach
</table>
@endif

@foreach($secciones as $s)
    @foreach($s['bloques'] as $bloque)
        <div class="seccion @if($loop->parent->first && $loop->first) salto @endif">
            @if($loop->first)<h2>{{ $s['nombre'] }}</h2>@endif
            <p><strong>@if(count($s['bloques']) > 1){{ $bloque->titulo }}@if($bloque->veredicto): @endif @endif{{ $bloque->veredicto?->cifra }}</strong>
                @if($bloque->veredicto?->lectura) — <span class="tono {{ $bloque->veredicto->tono }}">{{ $bloque->veredicto->lectura }}</span>@endif
            </p>
            @if($bloque->explicacion)<p>{{ $bloque->explicacion }}</p>@endif

            {{-- dompdf recorta, sin avisar, una fila más alta que la página: un
                 texto largo va en párrafos, que sí se parten. --}}
            @if(collect($bloque->filas)->flatten()->contains(fn($celda) => mb_strlen($celda) > 300 || substr_count($celda, "\n") > 8))
                @foreach($bloque->filas as $fila)
                    @if(count($fila) === 2)
                        <p><strong>{{ $fila[0] }}</strong><br>{!! nl2br(e($fila[1])) !!}</p>
                    @else
                        <p><strong>{{ $fila[0] }}</strong></p>
                        @foreach(array_slice($fila, 1, null, true) as $i => $celda)
                            <p style="margin: 0 0 4pt 10pt">{{ $bloque->columnas[$i] }}: {!! nl2br(e($celda)) !!}</p>
                        @endforeach
                    @endif
                @endforeach
            @elseif($bloque->filas)
                <table>
                    <thead><tr>@foreach($bloque->columnas as $columna)<th @if($loop->first && $loop->count === 2) style="width: 34%" @endif>{{ $columna }}</th>@endforeach</tr></thead>
                    @foreach($bloque->filas as $fila)
                        <tr>@foreach($fila as $celda)<td>{!! nl2br(e($celda)) !!}</td>@endforeach</tr>
                    @endforeach
                </table>
            @endif
        </div>
    @endforeach

    @if($s['observaciones'])<p><strong>Observaciones.</strong> {!! nl2br(e($s['observaciones'])) !!}</p>@endif
    @if($s['mejoras'])<p><strong>Acciones de mejora.</strong> {!! nl2br(e($s['mejoras'])) !!}</p>@endif
@endforeach

@if($pendientes)
    <h2>Pendientes</h2>
    <p>Sin validar todavía: {{ implode(', ', $pendientes) }}.</p>
@endif

</body>
</html>
