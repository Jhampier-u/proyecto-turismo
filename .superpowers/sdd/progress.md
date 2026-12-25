> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Redondeo, botones y portada

Origen: `docs/AUDITORIA-UX-2026-12.md` (2.8 y 2.17) y el redondeo pendiente.
Diseño: `docs/superpowers/specs/2026-12-25-controles-y-portada-design.md`
Rama: `controles-y-portada` sobre `main`. Suite: 847 → **856 tests**

## Hecho

- Redondeo `54e8bae`, portada `b2ca602`, botones `678c051`, y un remate para el
  teléfono.
- Revisión de la rama entera: cinco hallazgos corregidos. El mayor, que los
  botones de Involucrados no decían a un lector de pantalla de qué criterio
  eran; el arreglo alcanza a todas las matrices con píldoras.
- Probado en Chrome sin ventana a 375 y 1280 px (dos filas también a 360).

## Pendiente

- Nada de la rama: fusionada en `a456e50`, **856 tests** sobre `main`.
- Sin probar: Safari, Firefox, un teléfono real, un lector de pantalla,
  PostgreSQL.
- Punto 24 del traspaso: Potencialidad y la respuesta borrada.
