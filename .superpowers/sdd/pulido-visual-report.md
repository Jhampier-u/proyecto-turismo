# pulido-visual — informe de la rama

Bloque 4, el último, de las propuestas de `docs/AUDITORIA-UX-2026-12.md` §3. Un
subagente por tarea, revisión entre tareas y revisión final de la rama.

## T1 — Tablas anchas
27 tablas de 19 vistas pasan por `<x-tabla-desplazable>`. Cinco listados
recortaban sus columnas en el móvil o desbordaban la página: no estaban en la
spec y se incluyeron.

## T2 — Zonas sin foto
La spec pedía ignorar los artículos y a la vez «EC» para «El Cajas». Se resolvió
con la mayúscula: un artículo en minúscula se descarta, en mayúscula es nombre.

## T3 — Confirmaciones
Un solo `<dialog>` en el layout para 18 sitios. El respaldo nativo va una vez,
en línea en el componente, y no en el `onsubmit` de cada formulario como decía
la spec: con el bundle cargado habrían preguntado los dos.

## Lo que se encontró al revisar
- En el navegador: con `x-show`, el botón azul y el rojo convivían un cuadro y
  un clic rápido caía fuera y cancelaba. Ahora es una clase.
- Importante: borrar a un jefe dejaba sus zonas sin nadie que valide y el
  diálogo no lo decía. Ahora sí, con el número de zonas.
- El test de «borrar es peligro» se saltaba las vistas sin confirmación.

## Comprobado en Chrome, con los tres roles, a 375 y 1280
La sombra sale, se va al final y sale al conmutar a «Lista»; ninguna página
desborda. Cancelar con Intro, Escape, el botón o clic fuera no envía y el aviso
de cambios sigue activo. Aceptar valida (`accion_estado` llega) y borra. Guardar
un borrador no pregunta. Sin el bundle pregunta el navegador.

## Sin comprobar
Safari, Firefox, móvil real, lector de pantalla. Safari anterior a la 16 no
tiene `requestSubmit`: allí aceptar no enviaría.
