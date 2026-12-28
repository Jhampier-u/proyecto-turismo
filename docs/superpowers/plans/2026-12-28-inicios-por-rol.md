# Bloque 4, primera parte: inicios por rol, tareas, actividad y foto

Diseño: `docs/superpowers/specs/2026-12-28-plan-clientes-y-cuentas-design.md`.

**Objetivo:** que al entrar cada persona vea lo que le toca hacer, sin buscarlo.

## Decisiones

- **Una matriz tiene una sola persona a cargo** (`tareas`, única por zona y matriz). Asignarla otra
  vez la cambia de manos. Solo el jefe reparte, y solo entre el equipo de esa zona.
- **La tarea no guarda si está hecha:** lo está cuando la matriz está validada. Si se reabre,
  vuelve a estar pendiente sin que nadie la toque.
- **Se reparte en una pantalla por zona**, marcando varias matrices a la vez, y no una por una.
- **Tener la tarea no da ni quita permisos:** el resto del equipo puede seguir editando la matriz.
- **La actividad se anota al guardar el modelo**, igual que los avisos. Las ediciones seguidas de
  una persona en la misma matriz son una sola línea. Guarda el nombre de la matriz, no su id:
  la línea sigue diciendo algo si la evaluación se borra.
- **No se inventa actividad pasada:** empieza a contar desde esta versión.
- **La foto se recorta y se reduce en el navegador** antes de subirla: el servidor local no tiene
  GD, y así tampoco viaja la ubicación que guardan las fotos del teléfono.
- **El superadmin ve cuánto se usa la aplicación en cada cliente, no quién hizo qué.**
- **Un bloque vacío no se pinta.**
- **Fuera:** licencias por vencer (bloque 5); comparar zonas, Excel y los filtros de las listas
  (segunda parte); recordar por correo un plazo que vence, que necesita un programador de tareas
  en el servidor.

## Tareas

1. Tablas, `Tarea`, `Tareas` y la pantalla de reparto. Test: `TareasTest`.
2. `Actividad`, `Actividades` y su página. Test: `ActividadTest`.
3. Foto de perfil. Test: `FotoPerfilTest`.
4. Los cuatro inicios. Test: `IniciosTest`.
