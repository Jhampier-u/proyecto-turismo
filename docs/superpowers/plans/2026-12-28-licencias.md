# Licencias

Bloque 5 de `specs/2026-12-28-plan-clientes-y-cuentas-design.md`. Rama: `licencias`.

## Decisiones

- **Una licencia por cliente** (tabla `licencias`): nombre del plan, herramientas, zonas, personas,
  inicio y fin. Renovar es cambiar la fecha; lo anterior queda en la bitácora.
- **Sin licencia no hay límites.** Así los clientes que ya existen siguen igual; nuestro inicio los
  señala para ponérsela.
- **El inventario va siempre.** Vocación se ve al tener FIT y FET. Producto entra o no entero: sin
  él sale «En desarrollo».
- **Lo que no está en la licencia** se ve con candado y para qué sirve, no cuenta en el avance ni en
  las fichas, y el servidor cierra sus rutas. Sus datos se conservan.
- **Personas** cuenta las cuentas y las invitaciones que siguen vigentes.
- **Al vencer:** 30 días con todo funcionando y un aviso; después, ver y descargar. Cada persona
  sigue pudiendo cambiar su cuenta.
- **Los días** son los de Ecuador. La fecha de inicio solo informa: antes se puede ir preparando.
- **Avisos** a 60, 30 y 7 días, al vencer y al pasar a solo lectura. Producción no tiene tareas
  programadas: los lanza, una vez al día, la primera persona que abre su inicio.
- Los precios no se guardan ni se escriben aquí: el repositorio es público.

## Tareas

1. `Licencia`, `Organizacion::incluye()`, `Zona::incluye()`, límites de zonas y personas.
2. Middleware `Licenciada` (herramienta de la ruta) y `SoloLectura`.
3. Recuentos, fichas, Excel, comparación, tareas y bandeja del jefe: solo lo contratado.
4. Pantallas: licencia del cliente, columna y «Licencias por renovar» para nosotros; tarjeta en
   «Organización» y franja al vencer para el cliente.
5. Avisos en la campana y por correo.
6. Tests: un recorrido por todas las rutas de matrices, límites, fechas justas y avisos sin repetir.
