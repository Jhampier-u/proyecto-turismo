> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Licencias (bloque 5)

Rama: `licencias` sobre `main`. Suite: 1103 → **1123 tests**.
Plan: `docs/superpowers/plans/2026-12-28-licencias.md`.

## Hecho

- Las seis tareas del plan. Veintitrés sabotajes, todos cazados; tres pasaron a la primera y
  obligaron a completar los tests.
- Recorrido en navegador a 375, 768 y 1280 px: poner la licencia, lo no incluido, los límites, el
  plazo de gracia y la solo lectura.
- Fusionada en `main` (`cd4157e`), 1123 tests verdes sobre el resultado.

## Pendiente

- PostgreSQL y correo real antes de desplegar.
- Siguiente: bloque 6, manuales y cursos.
