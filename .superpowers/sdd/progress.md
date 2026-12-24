> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Ayuda al llenar (bloque 2 de las propuestas)

Origen: `docs/AUDITORIA-UX-2026-12.md`, §3.
Spec: `docs/superpowers/specs/2026-12-16-propuestas-auditoria-design.md`
Plan: `docs/superpowers/plans/2026-12-24-ayuda-al-llenar.md`
Rama: ayuda-al-llenar
Base de la rama: 8071f8a
Suite en la base: 729 tests

## Hecho

Suite en la rama: **756 tests** (729 en la base). Detalle en
`ayuda-al-llenar-report.md`.

- T1 `a349ee0`, `524dac6` — descripciones de nivel en FIT y FET.
- T2 `df0e1b7`, `8241dc2` — aviso de cambios sin guardar; inventario conserva
  lo escrito tras un error.
- T3 `ef7798d` — ayudas «?».
- Revisión de la rama `ec12a90`.

## Pendiente

- Permiso para fusionar en `main`.
