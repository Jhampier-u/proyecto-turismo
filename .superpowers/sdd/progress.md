> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — La imagen de Docker

Rama: `imagen-docker` sobre `main`. Suite: **1208 tests**, sin cambios.

## Hecho

- Imagen construida y probada con y sin disco persistente, contra PostgreSQL 16.
- Cuatro fallos corregidos: esquema del correo, enlace del disco, archivos locales dentro de la imagen y
  documentos accesibles sin sesión.
- Fusionada en `main` (`a67f03b`), 1208 tests verdes sobre el resultado.

## Pendiente

- Antes de publicar: proveedor de correo real y dónde guardar las fotos (disco o S3).
