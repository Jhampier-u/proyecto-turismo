@props(['codigo', 'titulo', 'boton' => true])

{{-- Una página de error. No consulta la base ni la sesión: puede ser justo lo
     que ha fallado. El botón lleva a /dashboard, que reparte según el rol y
     manda al login a quien no ha entrado. --}}
<x-guest-layout>
    <p class="text-sm font-semibold text-gray-500">Error {{ $codigo }}</p>
    <h1 class="mt-1 text-xl font-semibold text-gray-900">{{ $titulo }}</h1>
    <p class="mt-3 text-base text-gray-600">{{ $slot }}</p>

    @if($boton)
        <div class="mt-6">
            <x-boton :href="route('dashboard')">Volver al inicio</x-boton>
        </div>
    @endif
</x-guest-layout>
