> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Estilo ordenado

Diseño: `docs/superpowers/specs/2026-12-25-estilo-ordenado-design.md`.
Rama: `estilo-ordenado` sobre `main`. Suite: 958 → **961 tests**

## Hecho

- Pestañas de módulo como tarjetas, cabecera única y formularios en filas.
- Negrita solo en títulos; fuera fuentes, pesos, siglas y avisos repetidos.
- Definiciones largas plegadas; resultados lado a lado.
- Chrome a 375, 1280 y 1440 px como jefe, equipo y admin.

## Pendiente

- Decidir la fusión. Después, suite sobre `main`, SHA en el traspaso y subir.
