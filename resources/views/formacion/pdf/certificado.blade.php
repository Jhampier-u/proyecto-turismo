<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Certificado de {{ $c->nombre }}</title>
@include('operativo.zona.ficha-estilos')
<style>
    .marco { border: 2px solid #4f46e5; padding: 24mm 18mm; text-align: center; }
    .nombre { font-size: 26pt; margin: 8mm 0; }
    .curso { font-size: 16pt; margin: 6mm 0; }
    .pie { margin-top: 14mm; }
</style>
</head>
<body>
<div class="marco">
    <h1>Certificado</h1>
    <p>UDAExplore certifica que</p>
    <p class="nombre">{{ $c->nombre }}</p>
    <p>de {{ $c->organizacion }}, ha completado el curso</p>
    <p class="curso">{{ $c->curso }}</p>
    <p>de {{ $c->horas }} {{ $c->horas === 1 ? 'hora' : 'horas' }}, {{ $c->modalidad === 'linea' ? 'en línea' : 'presencial' }}, {{ $c->fechas() }}.</p>
    <p class="pie sub">Código {{ $c->codigoLegible() }}. Comprueba este certificado en {{ $c->enlace() }}</p>
</div>
</body>
</html>
