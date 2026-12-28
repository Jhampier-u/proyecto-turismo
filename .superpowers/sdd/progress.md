> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Comparar zonas, Excel y listas (bloque 4, segunda parte)

Rama: `comparar-y-excel` sobre `main`. Suite: 1081 → **1103 tests**.
Plan: `docs/superpowers/plans/2026-12-28-comparar-y-excel.md`.

## Hecho

- Las tres partes del plan. Dieciocho sabotajes, todos cazados.
- Los libros abiertos con Microsoft Excel: 33 hojas en una zona completa.
- Recorrido en navegador a 375, 768 y 1280 px, sin errores ni desbordes. La revisión visual sacó
  un fallo que ningún test veía: «Limpiar» salía en Usuarios sin filtro puesto. Ya tiene test.

## Pendiente

- Fusionada en `ddab756`, **1103 tests** sobre `main`.
- PostgreSQL y correo real antes de desplegar.
- Siguiente: bloque 5, licencias.
