{{-- Solo cuando ya venció. En el plazo de gracia, solo para quien puede renovarla. --}}
@php
    $usuario  = auth()->user();
    $licencia = $usuario?->organizacion?->licencia;
@endphp

@if($licencia?->vencida() && ($licencia->soloLectura() || $usuario->esAdmin()))
    <p role="status" class="mt-6 border p-4 rounded-xl {{ $licencia->soloLectura() ? 'bg-red-50 border-red-200 text-red-800' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
        Licencia: {{ lcfirst($licencia->situacion()) }}{{ $usuario->esAdmin() ? ' Habla con nosotros para renovarla.' : '' }}
    </p>
@endif
