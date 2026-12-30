@props(['valores' => []])

{{-- Con qué valores se abrió el formulario: al guardar, App\Servicios\SinPisar
     los compara para no borrar lo que otra persona guardó mientras tanto. Sale
     siempre de lo guardado, nunca de old(). --}}
<input type="hidden" name="partida" value="{{ json_encode($valores) }}">

@if($pisado = session('pisado'))
    <div role="alert" class="mb-6 basis-full rounded-xl border border-amber-200 bg-amber-50 p-4 text-base text-amber-900">
        <p>
            {{ $pisado['quien'] }} guardó cambios mientras lo tenías abierto. Todavía no se ha guardado lo tuyo.
            @if($pisado['sumadas'] > 0) {{ $pisado['sumadas'] === 1 ? 'Se añadió 1 respuesta suya' : "Se añadieron {$pisado['sumadas']} respuestas suyas" }} a lo que ves.@endif
        </p>
        @if($pisado['choques'] !== [])
            <p class="mt-2">Aquí escribieron cosas distintas:</p>
            <ul class="mt-1 list-disc list-inside [overflow-wrap:anywhere]">
                @foreach($pisado['choques'] as $choque)<li>{{ $choque }}</li>@endforeach
            </ul>
            <p class="mt-2">Se ve lo tuyo. Cambia lo que haga falta y vuelve a guardar.</p>
        @else
            <p class="mt-2">Revísalas y vuelve a validar.</p>
        @endif
    </div>
@endif
