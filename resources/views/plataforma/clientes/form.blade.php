@php
    $campo = 'w-full border-gray-300 rounded-md shadow-sm text-base';
    $volver = $cliente->exists ? route('plataforma.clientes.show', $cliente) : route('plataforma.clientes.index');
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-volver :href="$volver" :a="$cliente->exists ? $cliente->nombre : 'Clientes'" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">
            {{ $cliente->exists ? 'Editar cliente' : 'Nuevo cliente' }}
        </h2>
    </x-slot>

    <div class="py-6">
        <x-tarjeta>
            <form method="POST" action="{{ $cliente->exists ? route('plataforma.clientes.update', $cliente) : route('plataforma.clientes.store') }}">
                @csrf
                @if($cliente->exists) @method('PUT') @endif

                <div class="grid sm:grid-cols-2 gap-x-6 gap-y-5">
                    <div>
                        <label for="nombre" class="block text-sm text-gray-700 mb-2">Nombre</label>
                        <input type="text" id="nombre" name="nombre" class="{{ $campo }}" value="{{ old('nombre', $cliente->nombre) }}" placeholder="Ej: GAD Municipal de Gualaceo" maxlength="150" required>
                        <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
                    </div>
                    <div>
                        <label for="tipo" class="block text-sm text-gray-700 mb-2">Tipo</label>
                        <select id="tipo" name="tipo" class="{{ $campo }}" required>
                            <option value="">Selecciona…</option>
                            @foreach(\App\Models\Organizacion::TIPOS as $clave => $etiqueta)
                                <option value="{{ $clave }}" @selected(old('tipo', $cliente->tipo) === $clave)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('tipo')" class="mt-2" />
                    </div>
                    <div>
                        <label for="ruc" class="block text-sm text-gray-700 mb-2">RUC (opcional)</label>
                        <input type="text" id="ruc" name="ruc" inputmode="numeric" maxlength="13" class="{{ $campo }}" value="{{ old('ruc', $cliente->ruc) }}">
                        <x-input-error :messages="$errors->get('ruc')" class="mt-2" />
                    </div>
                    <div>
                        <label for="contacto_nombre" class="block text-sm text-gray-700 mb-2">Persona de contacto (opcional)</label>
                        <input type="text" id="contacto_nombre" name="contacto_nombre" class="{{ $campo }}" value="{{ old('contacto_nombre', $cliente->contacto_nombre) }}">
                        <x-input-error :messages="$errors->get('contacto_nombre')" class="mt-2" />
                    </div>
                    <div>
                        <label for="contacto_email" class="block text-sm text-gray-700 mb-2">Correo de contacto (opcional)</label>
                        <input type="email" id="contacto_email" name="contacto_email" class="{{ $campo }}" value="{{ old('contacto_email', $cliente->contacto_email) }}">
                        <x-input-error :messages="$errors->get('contacto_email')" class="mt-2" />
                    </div>
                    <div>
                        <label for="contacto_telefono" class="block text-sm text-gray-700 mb-2">Teléfono de contacto (opcional)</label>
                        <input type="tel" id="contacto_telefono" name="contacto_telefono" maxlength="20" class="{{ $campo }}" value="{{ old('contacto_telefono', $cliente->contacto_telefono) }}">
                        <x-input-error :messages="$errors->get('contacto_telefono')" class="mt-2" />
                    </div>
                </div>

                <div class="flex items-center justify-end mt-6">
                    <a href="{{ $volver }}" class="text-base text-gray-600 hover:text-gray-900 mr-4">Cancelar</a>
                    <x-boton>{{ $cliente->exists ? 'Guardar cambios' : 'Crear cliente' }}</x-boton>
                </div>
            </form>
        </x-tarjeta>
    </div>
</x-app-layout>
