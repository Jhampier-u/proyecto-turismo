<x-guest-layout>
    @auth
        <h1 class="text-xl font-semibold text-gray-900">Ya hay una sesión abierta</h1>
        <p class="mt-3 text-base text-gray-700">Has entrado como {{ auth()->user()->name }}. Cierra la sesión y vuelve a abrir el enlace para crear la cuenta nueva.</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-5 flex justify-end">
            @csrf
            <x-boton>Cerrar sesión</x-boton>
        </form>
    @else
        <h1 class="text-xl font-semibold text-gray-900">Crea tu cuenta</h1>
        <p class="mt-2 text-base text-gray-700">
            {{ $invitacion->organizacion->nombre }} · {{ $invitacion->role->etiqueta() }}@if($invitacion->zona) · {{ $invitacion->zona->nombre }}@endif
        </p>

        <form method="POST" action="{{ route('invitacion.aceptar', $token) }}" class="mt-6 space-y-5">
            @csrf
            <div>
                <p class="text-sm text-gray-700">Correo electrónico</p>
                <p class="mt-1 text-base text-gray-900 [overflow-wrap:anywhere]">{{ $invitacion->email }}</p>
            </div>
            <x-campos-persona />
            <x-campo nombre="password" etiqueta="Contraseña" tipo="password" required minlength="8" autocomplete="new-password" ayuda="8 caracteres o más." />
            <x-campo nombre="password_confirmation" etiqueta="Repite la contraseña" tipo="password" required autocomplete="new-password" />
            <x-aceptar-terminos />
            <div class="flex justify-end"><x-boton>Crear mi cuenta</x-boton></div>
        </form>
    @endauth
</x-guest-layout>
