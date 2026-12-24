# ayuda-al-llenar — informe de la rama

Bloque 2 de las propuestas de `docs/AUDITORIA-UX-2026-12.md` §3. Un subagente
por tarea, revisión después de cada una y revisión final de la rama.

## T1 — Descripciones de nivel
Los 135 textos se compararon por programa con el Excel: literales salvo las
erratas del plan, cada uno en su criterio. La revisión vio que los tests no
comprobaban QUÉ frase se ve: invertir la condición dejaba la suite en verde.
Ahora se afirma el `:class` exacto, y cuatro mutaciones la hacen fallar. Ratón
y foco van en variables separadas, y el foco se ve. Límite: un intercambio
entre dos criterios intermedios pasaría los tests.

## T2 — Aviso de cambios
Probado en Chromium con la aplicación real: 14 páginas, el diálogo sale al
cambiar un campo; tampoco avisa al guardar ni al validar. La revisión encontró
que inventario perdía lo escrito tras un error del servidor (anterior a la
rama): arreglado. Ningún test ejecuta el JavaScript.

## T3 — Ayudas «?»
Al contrastar el glosario con el código, tres textos del plan eran inexactos
(FX, CT, UC) y se corrigieron. Alpine reemplaza el `style` entero, así que
`x-show` y `x-bind:style` van en elementos distintos. Cerrar al desplazar sin
más rompía el Tab hacia un «?» fuera de la vista: solo se cierra si el botón
se ha movido.

## Revisión de la rama
Sin hallazgos críticos ni importantes. Arreglado: ids mandados como array daban
500 al guardar, el nombre accesible de las cabeceras, un test que podía pasar
en vacío, un comentario que la rama dejaba falso y la sigla partida en dos
líneas en la tabla de Concentración. Aceptado: §6, punto 20 del traspaso.
