> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — La aplicación contra PostgreSQL

Rama: `pruebas-postgres` sobre `main`. Suite: 1207 → **1208 tests**, en SQLite y en PostgreSQL 16.14.

## Hecho

- Suite, migraciones sobre datos antiguos y dos personas guardando en el mismo instante, con contraprueba
  sin el bloqueo.
- Corregido: el mismo actor o sitio registrado a la vez entraba dos veces.
- «Validar» en las dos listas frena si cambiaron con la página abierta.
- Fusionada en `main` (`d49e515`), 1208 tests verdes sobre el resultado.

## Pendiente

- Correo real e imagen de Docker, antes de publicar.
