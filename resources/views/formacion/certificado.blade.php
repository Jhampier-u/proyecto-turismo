<x-guest-layout amplio>
    <h1 class="text-xl font-semibold text-gray-900">Comprobar un certificado</h1>

    <form method="GET" class="mt-4 flex flex-wrap items-end gap-3">
        <div class="min-w-48 flex-1">
            <label for="codigo" class="block text-sm text-gray-700 mb-2">Código</label>
            <input type="text" id="codigo" name="codigo" value="{{ $codigo }}" required maxlength="20" autocomplete="off" placeholder="XXXX-XXXX-XXXX"
                   class="w-full border-gray-300 rounded-md shadow-sm text-base uppercase placeholder:normal-case focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <x-boton>Comprobar</x-boton>
    </form>

    @if($certificado?->anulado_at)
        <p role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-red-800">Este certificado fue anulado el {{ $certificado->anulado_at->timezone(config('turismo.zona_horaria'))->format('d/m/Y') }}: ya no es válido.</p>
    @elseif($certificado)
        <div role="status" class="mt-6 rounded-xl border border-green-200 bg-green-50 p-4">
            <p class="text-green-800">Certificado válido</p>
            <dl class="mt-3 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                @foreach([
                    'Nombre'       => $certificado->nombre,
                    'Organización' => $certificado->organizacion,
                    'Curso'        => $certificado->curso,
                    'Duración'     => $certificado->horas . ($certificado->horas === 1 ? ' hora' : ' horas'),
                    'Impartido'    => ucfirst($certificado->fechas()),
                ] as $dato => $valor)
                    <div><dt class="text-gray-600">{{ $dato }}</dt><dd class="mt-0.5 text-base text-gray-900 [overflow-wrap:anywhere]">{{ $valor }}</dd></div>
                @endforeach
            </dl>
        </div>
    @elseif($codigo !== '')
        <p role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-red-800">Ningún certificado tiene ese código. Revisa que esté bien escrito.</p>
    @endif
</x-guest-layout>
