{!! $asunto !!}

@foreach($lineas as $linea)
{!! $linea !!}

@endforeach
@if($codigo)
{!! $codigo !!}

@endif
@if($url)
{!! $boton !!}: {!! $url !!}

@endif
{!! config('app.name') !!}
