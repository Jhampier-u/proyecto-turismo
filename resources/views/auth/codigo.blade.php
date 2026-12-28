<x-guest-layout>
    <x-volver :href="route('login')" a="Iniciar sesión" class="mb-4" />
    <h1 class="text-xl font-semibold text-gray-900">Escribe el código</h1>
    <p class="mt-2 mb-5 text-base text-gray-700">
        Es la primera vez que entras desde este navegador. Te enviamos un código de 6 cifras a
        <span class="[overflow-wrap:anywhere]">{{ Str::mask($user->email, '•', 2, max(1, strpos($user->email, '@') - 2)) }}</span>.
    </p>

    <x-flash-exito />
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('codigo') }}">
        @csrf
        <x-campo nombre="codigo" etiqueta="Código" required autofocus maxlength="20" autocomplete="one-time-code" autocapitalize="none"
                 :ayuda="$user->esAdmin() || $user->esSuperadmin() ? 'También vale uno de tus códigos de respaldo.' : null" />
        <div class="mt-5 flex justify-end"><x-boton>Entrar</x-boton></div>
    </form>

    <form method="POST" action="{{ route('codigo.reenviar') }}" class="mt-4 border-t border-gray-200 pt-4">
        @csrf
        <button class="text-sm text-indigo-700 hover:underline">Enviar otro código</button>
    </form>
</x-guest-layout>
