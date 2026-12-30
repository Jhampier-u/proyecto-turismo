> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Avisar de lo que cambia después de pedir la validación

Rama: `cambios-tras-pedir` sobre `main`. Suite: 1172 → **1207 tests**.

## Hecho

- El jefe ve qué cambió desde que se la pidieron, y no puede validar algo que cambió con la página abierta.
- Probado con las treinta matrices. Once sabotajes, los once cazados.
- En navegador con dos sesiones, a 375, 768 y 1280 px.
- Fusionada en `main` (`0877342`), 1207 tests verdes sobre el resultado.

## Pendiente

- PostgreSQL, antes de publicar.
