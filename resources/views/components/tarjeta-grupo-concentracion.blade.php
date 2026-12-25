{{--
    Una tarjeta de tipo (atractivos) o sector (planta): encabezado con su
    subtotal en vivo y la rejilla de campos numéricos del grupo.

    Se extrae porque las dos secciones del formulario -atractivos y
    planta- repetían la misma tarjeta letra por letra, con la única
    diferencia de qué nivel del array la alimenta: el mismo problema de
    "un bloque nuevo hay que tocarlo dos veces sin que nada avise si se
    olvida una" que evaluacion_irritacion/form.blade.php ya evitó al unir
    sus dos bloques en un solo @foreach.
--}}
@props(['titulo', 'campos', 'grupoId', 'seccion', 'evaluacion', 'disabled' => false])

<div class="break-inside-avoid pb-8">
    <div class="flex items-baseline justify-between gap-3 pb-2 mb-1 border-b border-gray-200">
        <h5 class="font-semibold text-gray-900">{{ $titulo }}</h5>
        <span class="text-sm text-gray-600 tabular-nums"><span class="sr-only">Subtotal:</span> <span id="subtotal-{{ $grupoId }}">0</span></span>
    </div>

    @foreach($campos as $campo => $etiqueta)
        <x-input-concentracion
            :label="$etiqueta"
            :name="$campo"
            :val="$evaluacion->$campo"
            :disabled="$disabled"
            :grupo="$grupoId"
            :seccion="$seccion" />
    @endforeach
</div>
