<x-guest-layout>
    <h1 class="text-xl font-semibold text-gray-900">Completa tu cuenta</h1>
    <p class="mt-2 mb-6 text-base text-gray-700">Solo te lo pedimos esta vez.</p>

    <form method="POST" action="{{ route('cuenta.completar.guardar') }}" class="space-y-5">
        @csrf
        <x-campos-persona :user="$user" />
        <x-aceptar-terminos />
        <div class="flex justify-end"><x-boton>Guardar y seguir</x-boton></div>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 border-t border-gray-200 pt-4">
        @csrf
        <button class="text-sm text-gray-600 hover:underline">Cerrar sesión</button>
    </form>
</x-guest-layout>
