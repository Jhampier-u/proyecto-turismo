> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Arreglos del recorrido

Rama: `recorrido` sobre `main`. Suite: 1147 → **1172 tests**.
Plan: `docs/superpowers/plans/2026-12-30-recorrido.md`.

## Hecho

- Los doce hallazgos. Treinta sabotajes: cuatro se escaparon a la primera. Tres pedían un caso más, que
  está en `test_reglas_de_la_fusion`; el cuarto era código que sobraba, y se quitó.
- En navegador, con dos sesiones a la vez: sumar, chocar e insistir. Primer uso a 375, 768 y 1280 px,
  una foto de 12 MB (sube en 1,5 MB), tres peticiones con un solo correo y «Siguiente» al validar.
- Fusionada en `main` (`65d12d6`), 1172 tests verdes sobre el resultado.

## Pendiente

- PostgreSQL, antes de publicar.
