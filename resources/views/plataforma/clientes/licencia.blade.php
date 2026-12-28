@php $marcadas = (array) old('herramientas', $licencia->herramientas); @endphp

<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('plataforma.clientes.show', $cliente)" :a="$cliente->nombre" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Licencia</h2>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />

        <form method="POST" action="{{ route('plataforma.clientes.licencia.guardar', $cliente) }}" class="grid gap-6 items-start lg:grid-cols-2">
            @csrf @method('PUT')

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Plazo y tamaño</h3>
                <div class="grid sm:grid-cols-2 gap-x-6 gap-y-5">
                    <div class="sm:col-span-2">
                        <x-campo nombre="plan" etiqueta="Nombre del plan (opcional)" :valor="$licencia->plan" maxlength="60" autocomplete="off" />
                    </div>
                    <x-campo nombre="inicio" etiqueta="Empieza" tipo="date" :valor="$licencia->inicio->toDateString()" required />
                    <x-campo nombre="fin" etiqueta="Vence" tipo="date" :valor="$licencia->fin->toDateString()" required />
                    <x-campo nombre="max_zonas" etiqueta="Zonas" tipo="number" min="1" max="9999" :valor="$licencia->max_zonas" placeholder="Sin límite"
                             :ayuda="$zonas === 1 ? 'Ahora tiene 1.' : 'Ahora tiene ' . $zonas . '.'" />
                    <x-campo nombre="max_personas" etiqueta="Personas" tipo="number" min="1" max="9999" :valor="$licencia->max_personas" placeholder="Sin límite"
                             :ayuda="'Ahora ' . ($personas === 1 ? 'tiene 1' : 'tiene ' . $personas) . ', con las invitadas.'" />
                </div>
                <p class="mt-5 text-sm text-gray-600">Al vencer, todo sigue funcionando {{ \App\Models\Licencia::GRACIA }} días. Después solo se puede ver y descargar.</p>
            </x-tarjeta>

            <x-tarjeta>
                <fieldset>
                    <legend class="text-lg font-semibold text-gray-900">Herramientas</legend>
                    <p class="mt-1 text-sm text-gray-600">El inventario va siempre. Quitar una la esconde, no borra sus datos.</p>
                    <x-input-error :messages="$errors->get('herramientas')" class="mt-2" />
                    <div class="mt-3 grid sm:grid-cols-2 gap-x-6">
                        @foreach($herramientas as $clave => $nombre)
                            <label class="flex items-start gap-3 py-2.5 text-base text-gray-900 cursor-pointer">
                                <input type="checkbox" name="herramientas[]" value="{{ $clave }}" @checked(in_array($clave, $marcadas, true))
                                       class="mt-0.5 h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                {{ $nombre }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-3 text-sm text-gray-600">Con FIT y FET se incluye también la Vocación del territorio.</p>
                </fieldset>
            </x-tarjeta>

            <div class="lg:col-span-2 flex items-center justify-end">
                <a href="{{ route('plataforma.clientes.show', $cliente) }}" class="text-base text-gray-600 hover:text-gray-900 mr-4">Cancelar</a>
                <x-boton>Guardar licencia</x-boton>
            </div>
        </form>
    </div>
</x-app-layout>
