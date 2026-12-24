# panel-admin — informe de la rama

Bloque 3 de las propuestas de `docs/AUDITORIA-UX-2026-12.md` §3. Un subagente
por tarea, revisión y revisión final de la rama.

## T1 — Los datos
Consultas fijas comprobadas con 1 y 5 zonas. `deZona()` y la ficha dan lo mismo
que antes, con las mismas consultas. La revisión encontró que subir solo fotos
no contaba como edición: `InventarioImagen` ahora toca a su recurso.

## T2 — La pantalla
El plan decía que los demás tests del panel seguían valiendo; uno exigía «1
lugares» y se reescribió. En el navegador, un nombre sin espacios desbordaba la
página a 375 px y sacaba la vocación de la tabla a 1280: arreglado. `?page=99`
decía «Todavía no hay zonas»: arreglado.

## Revisión de la rama
Un hallazgo importante, que la revisión de T1 no vio porque no cruzaba con la
gestión de usuarios: un jefe degradado a otro rol bloquea la zona y el panel
decía «1 matriz por validar · jefe X». Ahora da el aviso rojo.

## Comprobado en la aplicación real
Los tres avisos con su color, tabla entera a 1280 y desplazable dentro de su
tarjeta a 1024 y 375, sin desborde de página; todos los enlaces dan 200; jefe y
equipo reciben 403. El aviso del jefe degradado, solo con tests.

## Sin comprobar
PostgreSQL (el SQL compilado es válido, no se ejecutó), otros navegadores,
lector de pantalla.
