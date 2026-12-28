> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Cuentas e invitaciones (bloque 2)

Rama: `cuentas-e-invitaciones` sobre `main`. Suite: 983 → **1010 tests**.
Plan: `docs/superpowers/plans/2026-12-28-cuentas-e-invitaciones.md`.

## Hecho

- Las cuatro tareas del plan. Diez sabotajes; el que no cazaba ningún test ya tiene el suyo.
- Migración de ida y vuelta sobre una copia de datos reales.
- Recorrido en navegador con correo local: invitar, registrarse, código, respaldo, cambio de
  correo, cierre de sesiones. Sin desbordes a 375, 768 y 1280 px.

## Pendiente

- Fusionada en `2f029d8`, **1010 tests** sobre `main`.
- PostgreSQL y correo real antes de desplegar. Revisión jurídica de los textos legales.
- Siguiente: bloque 3, avisos y validaciones.
