@props(['zona'])

{{-- La parte de arriba de la tarjeta de una zona. Sin foto, una franja baja:
     un bloque del alto de la foto ocupaba media tarjeta para no decir nada.
     Las iniciales repiten el nombre que va debajo, así que no se leen en voz
     alta. --}}
@if($zona->imagen_path)
    <div class="h-40 overflow-hidden rounded-t-xl">
        <x-foto :ruta="$zona->imagen_path" :alt="$zona->nombre" class="w-full h-full object-cover" />
    </div>
@else
    <div class="h-14 px-6 flex items-center bg-gradient-to-r from-blue-100 to-indigo-200 rounded-t-xl">
        <span class="text-xl font-semibold text-indigo-700 select-none" aria-hidden="true">{{ $zona->iniciales() }}</span>
    </div>
@endif
