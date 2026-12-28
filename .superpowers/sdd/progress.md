> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Manuales y cursos (bloque 6)

Rama: `formacion` sobre `main`. Suite: 1123 → **1147 tests**.
Plan: `docs/superpowers/plans/2026-12-28-formacion.md`.

## Hecho

- Las seis tareas del plan. Treinta y un sabotajes: veintinueve cazados a la primera. Uno obligó a
  comparar el recuento exacto de Concentración; el otro (cambiar el cliente al editar un curso) no
  cambia nada, porque el campo tampoco es asignable en el modelo.
- Recorrido en navegador a 375, 768 y 1280 px: crear un curso, inscribir, pasar asistencia, emitir y
  anular certificados, subir documentos, y pedir y responder una tutoría.
- Revisados a ojo los PDF. Corregidos: la marca del certificado y las fichas sin las frases.
- Fusionada en `main` (`43068b2`), 1147 tests verdes sobre el resultado.

## Pendiente

- PostgreSQL y correo real antes de desplegar. Reconstruir la imagen de Docker.
