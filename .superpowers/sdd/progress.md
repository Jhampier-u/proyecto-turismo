> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Avisos y validaciones (bloque 3)

Rama: `avisos-y-validaciones` sobre `main`. Suite: 1010 → **1059 tests**.
Plan: `docs/superpowers/plans/2026-12-28-avisos-y-validaciones.md`.

## Hecho

- Las tres tareas del plan. Doce sabotajes: diez cazados; de los otros dos, uno era una condición
  que sobraba (quitada) y el otro ya tiene su test.
- Migración de ida y vuelta sobre una copia de datos reales.
- Recorrido en navegador con correo local: pedir, retirar, devolver, validar, reabrir, avisos y
  preferencias. Sin desbordes a 375, 768 y 1280 px.

## Pendiente

- Fusionada en `a77ad2a`, **1059 tests** sobre `main`.
- PostgreSQL y correo real antes de desplegar.
- Siguiente: bloque 4, inicios por rol y foto de perfil.
