@php $exigido = ($campo['opcional'] ?? false) ? '' : 'data-exigido'; @endphp
{{-- Un campo suelto de un formulario por secciones: $id, $enviado, $campo, $valor, $error. --}}
<div class="{{ in_array($campo['tipo'], ['parrafo', 'casillas'], true) ? 'sm:col-span-2' : '' }}">
    @if($campo['tipo'] === 'casillas')
        <fieldset {{ $exigido }}>
            <legend class="text-sm font-medium text-gray-700">{{ $campo['etiqueta'] }}</legend>
            <p class="text-sm text-gray-500">Marca todas las que correspondan.</p>
            <div class="mt-2 space-y-2">
                @foreach($campo['opciones'] as $opcion => $texto)
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="{{ $enviado }}[]" value="{{ $opcion }}" @checked(in_array($opcion, (array) $valor, true)) @disabled($bloqueado)
                               class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        {{ $texto }}
                    </label>
                @endforeach
            </div>
        </fieldset>
    @else
        <label for="{{ $id }}" class="block text-sm text-gray-700">
            {{ $campo['etiqueta'] }}@if($campo['opcional'] ?? false) <span class="font-normal text-gray-500">(opcional)</span>@endif
        </label>
        @if($campo['ayuda'] ?? null)<p class="text-sm text-gray-500">{{ $campo['ayuda'] }}</p>@endif

        @if($campo['tipo'] === 'parrafo')
            <textarea {{ $exigido }} id="{{ $id }}" name="{{ $enviado }}" rows="3" maxlength="5000" @disabled($bloqueado) class="mt-1 {{ $claseCampo }}">{{ $valor }}</textarea>
        @else
            <input {{ $exigido }} id="{{ $id }}" name="{{ $enviado }}" value="{{ $valor }}" @disabled($bloqueado) class="mt-1 {{ $claseCampo }}"
                   @if($campo['tipo'] === 'numero') type="number" step="{{ ($campo['entero'] ?? false) ? 1 : 'any' }}" min="{{ $campo['min'] ?? 0 }}" @isset($campo['max']) max="{{ $campo['max'] }}" @endisset
                   @elseif($campo['tipo'] === 'fecha') type="date"
                   @else type="text" maxlength="255" @endif>
        @endif
    @endif

    @if($error)<p class="text-sm text-red-600 mt-1">{{ $error }}</p>@endif
</div>
