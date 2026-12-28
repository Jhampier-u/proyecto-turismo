> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Clientes y permisos (bloque 1)

Rama: `clientes-y-permisos` sobre `main`. Suite: 966 → **983 tests**.
Plan: `docs/superpowers/plans/2026-12-28-clientes-y-permisos.md`.

## Hecho

- Las cinco tareas del plan. Cuatro sabotajes del filtro y de los permisos hacen fallar los tests.
- Recorrido en navegador con clics de ratón: crear cliente, añadir admin, soporte, equipo,
  suspender y reactivar. Sin desbordes a 375, 768 y 1280 px.

## Pendiente

- Fusionada en `6b5ddd9`, **983 tests** sobre `main`.
- Probar la migración en PostgreSQL antes de desplegar.
- Siguiente: bloque 2, cuentas e invitaciones.
