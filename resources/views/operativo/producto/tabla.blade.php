<x-tabla-desplazable class="mt-6">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>@foreach($columnas as $columna)<th scope="col" class="px-4 py-2 text-left font-medium text-gray-600">{{ $columna }}</th>@endforeach</tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @foreach($filas as $fila)
                <tr>@foreach($fila as $celda)<td class="px-4 py-2 align-top text-gray-900 whitespace-pre-line [overflow-wrap:anywhere] {{ mb_strlen($celda) > 40 ? 'min-w-[16rem]' : 'min-w-[5rem]' }}">{{ $celda }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
</x-tabla-desplazable>
