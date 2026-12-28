@props(['bloqueado', 'validada', 'sustantivo' => 'matriz'])

{{-- El pie de los formularios: guardar y, para el jefe, validar. El aviso de
     reapertura va aquí porque el jefe nunca está bloqueado: sin él, guardar un
     borrador reabriría una matriz validada sin avisar. --}}
@unless($bloqueado || auth()->user()?->esSuperadmin())
    <div class="flex flex-wrap items-center justify-end gap-3">
        @if($validada && auth()->user()->esJefe())
            <x-aviso-reapertura :sustantivo="$sustantivo" class="w-full" />
        @endif
        <x-boton variante="secundario" name="accion_estado" value="borrador">Guardar borrador</x-boton>
        @if(auth()->user()->esJefe())
            <x-boton name="accion_estado" value="confirmado"
                     data-confirmar="El equipo ya no podrá editarla. Tú podrás reabrirla guardando un borrador."
                     data-confirmar-titulo="¿Validar esta matriz?"
                     data-confirmar-boton="Validar">Validar</x-boton>
        @endif
    </div>
@endunless
