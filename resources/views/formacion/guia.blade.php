<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('formacion.index')" a="Formación" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Guía rápida</h2>
    </x-slot>

    <div class="py-6">
        <nav aria-label="Guías por rol" class="mb-6 flex flex-wrap gap-2">
            @foreach(\App\Servicios\GuiaRapida::ROLES as $clave => $otra)
                <a href="{{ route('formacion.guia', $clave) }}" @if($clave === $rol) aria-current="page" @endif
                   class="rounded-lg border px-4 py-2 text-sm {{ $clave === $rol ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">{{ $otra['nombre'] }}</a>
            @endforeach
        </nav>

        <ol class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($guia['pasos'] as $titulo => $texto)
                <li>
                    <x-tarjeta class="h-full">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-base text-indigo-700" aria-hidden="true">{{ $loop->iteration }}</span>
                        <h3 class="mt-3 text-lg font-semibold text-gray-900">{{ $titulo }}</h3>
                        <p class="mt-1 text-base text-gray-700">{{ $texto }}</p>
                    </x-tarjeta>
                </li>
            @endforeach
        </ol>
    </div>
</x-app-layout>
