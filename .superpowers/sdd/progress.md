> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Dos columnas y validar solo completa

Rama: `dos-columnas` sobre `main`. Suite: 963 → **965 tests**. Reglas 11 y 12 del diseño
`docs/superpowers/specs/2026-12-25-estilo-ordenado-design.md`.

## Hecho

- Criterios de dos en dos desde 1280 px; vistos a 375, 1100, 1280 y 1440 px.
- «Validar» con huecos dice cuántos faltan y lleva al primero.
- «Activar todos los campos» devuelve a borrador una validada que queda a medias.

## Pendiente

- Nada de esta rama: fusionada en `aa3ea0b`, **965 tests** sobre `main`.
