<x-app-layout>
    <x-slot name="header">
        <x-volver :href="route('dashboard')" a="Inicio" class="mb-3" />
        <h2 class="font-semibold text-2xl text-gray-900 leading-tight">Mi cuenta</h2>
    </x-slot>

    <div class="py-6">
        <x-flash-exito />

        <div class="grid gap-6 xl:grid-cols-2 items-start">
            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Mis datos</h3>
                <div class="mb-6 flex flex-wrap items-center gap-x-5 gap-y-3">
                    <x-avatar :user="$user" tamano="grande" />
                    <form method="POST" action="{{ route('cuenta.foto') }}" enctype="multipart/form-data" x-data="foto">
                        @csrf
                        <input type="file" name="foto" x-ref="foto" accept="image/jpeg,image/png,image/webp" aria-label="Foto de perfil" class="sr-only" tabindex="-1" x-on:change="elegir">
                        <x-boton type="button" variante="secundario" x-on:click="$refs.foto.click()">{{ $user->foto_path ? 'Cambiar foto' : 'Subir foto' }}</x-boton>
                    </form>
                    @if($user->foto_path)
                        <form method="POST" action="{{ route('cuenta.foto.quitar') }}" data-confirmar="Se verán tus iniciales en su lugar."
                              data-confirmar-titulo="¿Quitar tu foto?" data-confirmar-boton="Quitar" data-confirmar-peligro>
                            @csrf @method('DELETE')
                            <x-boton variante="secundario">Quitar</x-boton>
                        </form>
                    @endif
                    <x-input-error :messages="$errors->foto->get('foto')" class="w-full" />
                </div>
                <form method="POST" action="{{ route('profile.update') }}" class="grid sm:grid-cols-2 gap-x-6 gap-y-5">
                    @csrf @method('PATCH')
                    <x-campos-persona :user="$user" />
                    <div class="sm:col-span-2 flex justify-end"><x-boton>Guardar</x-boton></div>
                </form>
            </x-tarjeta>

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Contraseña</h3>
                <form method="POST" action="{{ route('password.update') }}" class="grid sm:grid-cols-2 gap-x-6 gap-y-5">
                    @csrf @method('PUT')
                    <div class="sm:col-span-2">
                        <x-campo nombre="current_password" etiqueta="Contraseña actual" tipo="password" bolsa="updatePassword" required autocomplete="current-password" />
                    </div>
                    <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" bolsa="updatePassword" required minlength="8" autocomplete="new-password" />
                    <x-campo nombre="password_confirmation" etiqueta="Repite la contraseña" tipo="password" bolsa="updatePassword" required autocomplete="new-password" />
                    <div class="sm:col-span-2 flex justify-end"><x-boton>Cambiar contraseña</x-boton></div>
                </form>
            </x-tarjeta>

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Correo</h3>
                <p class="text-base text-gray-700 [overflow-wrap:anywhere]">{{ $user->email }}</p>
                @if($user->email_pendiente)
                    <p class="mt-1 text-sm text-amber-800 [overflow-wrap:anywhere]">Falta confirmar {{ $user->email_pendiente }}.</p>
                @endif
                <details class="mt-4 border-t border-gray-200 pt-4" @if($errors->correo->any()) open @endif>
                    <summary class="cursor-pointer text-sm text-indigo-700">Cambiar correo</summary>
                    <form method="POST" action="{{ route('cuenta.correo') }}" class="mt-4 grid sm:grid-cols-2 gap-x-6 gap-y-5">
                        @csrf
                        <x-campo nombre="email" etiqueta="Correo nuevo" tipo="email" bolsa="correo" required autocomplete="email" />
                        <x-campo id="correo_clave" nombre="current_password" etiqueta="Tu contraseña" tipo="password" bolsa="correo" required autocomplete="current-password" />
                        <div class="sm:col-span-2 flex justify-end"><x-boton>Enviar confirmación</x-boton></div>
                    </form>
                </details>
            </x-tarjeta>

            <x-tarjeta>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Sesiones</h3>
                @if($conCodigo && $navegadores->isNotEmpty())
                    <p class="text-sm text-gray-600">En estos navegadores no te pedimos el código:</p>
                    <ul class="mt-2 divide-y divide-gray-200 text-sm">
                        @foreach($navegadores as $navegador)
                            <li class="py-2 flex flex-wrap justify-between gap-x-4">
                                <span class="text-gray-900">{{ $navegador->nombre }}</span>
                                <span class="text-gray-500">Hasta el {{ $navegador->expira_at->timezone(config('turismo.zona_horaria'))->format('d/m/Y') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-base text-gray-700">Si entraste en un equipo que no es tuyo, cierra aquí esa sesión.</p>
                @endif
                <details class="mt-4 border-t border-gray-200 pt-4" @if($errors->sesiones->any()) open @endif>
                    <summary class="cursor-pointer text-sm text-indigo-700">Cerrar las demás sesiones</summary>
                    <form method="POST" action="{{ route('cuenta.sesiones') }}" class="mt-4 space-y-5">
                        @csrf
                        <x-campo id="sesiones_clave" nombre="current_password" etiqueta="Tu contraseña" tipo="password" bolsa="sesiones" required autocomplete="current-password" />
                        <div class="flex justify-end"><x-boton>Cerrar las demás</x-boton></div>
                    </form>
                </details>
            </x-tarjeta>

            @if($avisosPorCorreo)
                <x-tarjeta>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Avisos por correo</h3>
                    <p class="text-base text-gray-700">En la aplicación te llegan todos. Elige cuáles quieres también por correo.</p>
                    <form method="POST" action="{{ route('cuenta.avisos') }}" class="mt-4">
                        @csrf @method('PATCH')
                        <div class="space-y-3">
                            @foreach($avisosPorCorreo as $tipo => $texto)
                                <label class="flex items-start gap-3 text-base text-gray-900">
                                    <input type="checkbox" name="correo[]" value="{{ $tipo }}" @checked(! in_array($tipo, $user->sin_correo ?? [], true))
                                           class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                    {{ $texto }}
                                </label>
                            @endforeach
                        </div>
                        <div class="mt-5 flex justify-end"><x-boton>Guardar avisos</x-boton></div>
                    </form>
                </x-tarjeta>
            @endif

            @if($conCodigo && ($user->esAdmin() || $user->esSuperadmin()))
                <x-tarjeta>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Códigos de respaldo</h3>
                    @if(session('codigos'))
                        <p class="text-base text-gray-700">Guárdalos ahora: no se volverán a mostrar. Cada uno sirve una vez.</p>
                        <ul class="mt-3 grid grid-cols-2 gap-2 font-mono text-base text-gray-900" data-codigos>
                            @foreach(session('codigos') as $codigo)<li>{{ $codigo }}</li>@endforeach
                        </ul>
                    @else
                        <p class="text-base text-gray-700">
                            {{ $respaldo === 0 ? 'Te dejan entrar si el correo falla. Todavía no tienes ninguno.' : "Te dejan entrar si el correo falla. Te quedan {$respaldo}." }}
                        </p>
                    @endif
                    <details class="mt-4 border-t border-gray-200 pt-4" @if($errors->respaldo->any()) open @endif>
                        <summary class="cursor-pointer text-sm text-indigo-700">Crear códigos nuevos</summary>
                        <form method="POST" action="{{ route('cuenta.respaldo') }}" class="mt-4 space-y-5">
                            @csrf
                            <x-campo id="respaldo_clave" nombre="current_password" etiqueta="Tu contraseña" tipo="password" bolsa="respaldo" required autocomplete="current-password"
                                     ayuda="Los anteriores dejarán de servir." />
                            <div class="flex justify-end"><x-boton>Crear códigos</x-boton></div>
                        </form>
                    </details>
                </x-tarjeta>
            @endif
        </div>
    </div>
</x-app-layout>
