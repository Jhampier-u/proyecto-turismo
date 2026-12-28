@props(['user' => null])

<x-campo nombre="name" etiqueta="Nombres completos" :valor="$user?->name" required maxlength="255" autocomplete="name" />
<x-campo nombre="usuario" etiqueta="Usuario" :valor="$user?->usuario" required maxlength="30" autocomplete="username" autocapitalize="none" spellcheck="false"
         ayuda="Para entrar sin escribir el correo. Por ejemplo: ana.perez" />
<x-campo nombre="telefono" etiqueta="Teléfono (opcional)" tipo="tel" :valor="$user?->telefono" maxlength="20" autocomplete="tel" />
<x-campo nombre="cargo" etiqueta="Cargo (opcional)" :valor="$user?->cargo" maxlength="100" autocomplete="organization-title" />
