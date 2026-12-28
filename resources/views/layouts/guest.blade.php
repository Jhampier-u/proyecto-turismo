<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        {{--
            La misma fuente que layouts/app: `fontFamily.sans` es global, así
            que las páginas de autenticación ya pedían Inter por CSS
            mientras descargaban Figtree, que ya no referencia ninguna regla.
            El resultado no era Figtree ni Inter, sino la fuente del sistema.
        --}}
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        {{--
            Mismo fondo y misma tarjeta que el resto de la aplicación. Este
            layout se había quedado fuera: con bg-gray-100 y una caja propia
            de shadow-md sin borde, la primera pantalla que ve cualquiera era
            la única que no seguía el sistema.
        --}}
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-50">
            <div>
                <a href="/" class="block">
                    <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                    <span class="block text-center text-lg font-semibold text-gray-800">{{ config('app.name') }}</span>
                </a>
            </div>

            <x-tarjeta class="w-full {{ $amplio ? 'sm:max-w-2xl' : 'sm:max-w-md' }} mt-6 sm:mb-6 overflow-hidden">
                {{ $slot }}
            </x-tarjeta>
        </div>
    </body>
</html>
