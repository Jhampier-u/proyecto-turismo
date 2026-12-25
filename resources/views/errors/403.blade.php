<x-pagina-error codigo="403" titulo="No puedes entrar aquí">
    {{ __($exception->getMessage() ?: 'This action is unauthorized.') }}
</x-pagina-error>
