<!DOCTYPE html>
<html lang="es">
<body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#111827">
<div style="max-width:520px;margin:0 auto;padding:28px;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px">
    <h1 style="margin:0 0 16px;font-size:20px">{{ $asunto }}</h1>
    @foreach($lineas as $linea)
        <p style="margin:0 0 14px;font-size:16px;line-height:1.5">{{ $linea }}</p>
    @endforeach
    @if($codigo)
        <p style="margin:20px 0;font-size:30px;letter-spacing:6px">{{ $codigo }}</p>
    @endif
    @if($url)
        <p style="margin:22px 0"><a href="{{ $url }}" style="display:inline-block;padding:12px 20px;background:#4f46e5;color:#ffffff;border-radius:8px;text-decoration:none">{{ $boton }}</a></p>
        <p style="margin:0;font-size:13px;color:#6b7280;word-break:break-all">Si el botón no funciona, copia esta dirección: {{ $url }}</p>
    @endif
    <p style="margin:24px 0 0;font-size:13px;color:#6b7280">{{ config('app.name') }}</p>
</div>
</body>
</html>
