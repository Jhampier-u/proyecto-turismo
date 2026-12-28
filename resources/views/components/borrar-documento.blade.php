@props(['documento'])

<form method="POST" action="{{ route('plataforma.documentos.destroy', $documento) }}"
      data-confirmar="Dejará de estar disponible para los clientes. Esta acción no se puede deshacer."
      data-confirmar-titulo="¿Borrar «{{ $documento->titulo }}»?" data-confirmar-boton="Borrar" data-confirmar-peligro>
    @csrf @method('DELETE')
    <x-boton variante="secundario" tamano="compacto" class="text-red-700" :aria-label="'Borrar ' . $documento->titulo">Borrar</x-boton>
</form>
