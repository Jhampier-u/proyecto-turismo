# Bloque 3: avisos y validaciones

Diseño: `docs/superpowers/specs/2026-12-28-plan-clientes-y-cuentas-design.md`.

**Objetivo:** que nadie tenga que avisar por fuera de que una matriz está lista, validada o devuelta.

## Decisiones

- **El cambio de estado se escucha en un solo sitio** (`Validaciones::alGuardar`, evento `saved` de
  los once modelos), no en cada controlador: así una matriz no puede olvidarse de avisar.
- **`Matriz`** es la única que sabe si una matriz está completa, dónde se abre y cómo se llama.
- **Una solicitud abierta por matriz**, garantizada por la columna única `clave_abierta`, que se
  vacía al resolverla.
- **La pide el equipo.** El admin también rellena, pero no depende del jefe para nada más.
- **La bandeja lleva a los resultados** y allí se valida o se devuelve: nadie valida sin mirar.
  Devolver exige un comentario; validar, no.
- Al validar desde el formulario de siempre, la solicitud abierta también se cierra.
- **Correo** después de responder la página, y solo si la persona no lo apagó en «Mi cuenta».
- **Nadie recibe aviso de lo que hace él mismo.**
- **Fuera:** el aviso de licencia, que va con las licencias (bloque 5).

## Tareas

1. Tablas, modelos, `Matriz`, `Avisos` y `Validaciones`.
2. Campana, página «Avisos» y preferencias. Test: `AvisosTest`.
3. Pedir, validar, devolver y «Por validar». Test: `ValidacionesTest`.
