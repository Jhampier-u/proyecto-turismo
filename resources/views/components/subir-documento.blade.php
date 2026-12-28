@props(['curso' => null])

{{-- El formulario para subir un archivo, a la biblioteca o a un curso. --}}
<form method="POST" action="{{ route('plataforma.documentos.store') }}" enctype="multipart/form-data" {{ $attributes }}>
    @csrf
    @if($curso)<input type="hidden" name="curso_id" value="{{ $curso->id }}">@endif
    <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
        <x-campo nombre="titulo" id="documento-titulo" etiqueta="Título" bolsa="documento" maxlength="150" required autocomplete="off" />
        <div>
            <label for="archivo" class="block text-sm text-gray-700 mb-2">Archivo</label>
            <input type="file" id="archivo" name="archivo" required accept="{{ collect(\App\Models\Documento::EXTENSIONES)->map(fn ($e) => '.' . $e)->join(',') }}"
                   class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border file:border-gray-300 file:bg-white file:px-3 file:py-2 file:text-sm file:text-gray-700">
            <p class="mt-1.5 text-sm text-gray-500">PDF, Office o imagen, hasta 20 MB.</p>
            <x-input-error :messages="$errors->documento->get('archivo')" class="mt-2" />
        </div>
    </div>
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        @if($curso)
            <span></span>
        @else
            <label class="flex items-center gap-3 text-sm text-gray-900 cursor-pointer">
                <input type="checkbox" name="con_manual" value="1" @checked(old('con_manual')) class="h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                Solo para quien tiene el manual
            </label>
        @endif
        <x-boton variante="secundario">Subir</x-boton>
    </div>
</form>
