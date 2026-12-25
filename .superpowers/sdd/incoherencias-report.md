# Informe — `espanol-y-usuarios` y `una-sola-forma`

Suite: 812 → 825 → **847**. `npm run build` correcto.

## Comprobado en Chrome (headless), 375 y 1280 px

- Login con error, recuperar contraseña, perfil, paginación, 403, 404 y 405.
- Cambio de rol de un jefe con zonas: rechazado, con el motivo junto al campo.
- Las ocho matrices y las dos listas se validan, llegan a Resultados y enseñan
  el aviso una vez. Validar con huecos señala cada campo.
- Potencialidad: el borrador se queda en el formulario; sin campos activos no
  se valida y dice por qué.
- El medidor del VTT cabe en el teléfono. La cifra quedaba tapada por el pivote.
- Ninguna de las páginas revisadas desborda a lo ancho.

## Lo que encontró la revisión, corregido en `2fce927`

- Percepción pintaba dos veces el aviso de error.
- Potencialidad se podía validar vacía.
- 405 y 413 salían en inglés; el 413 se alcanzaba subiendo fotos.
- Erratas del punto 2.14 («civíl», «Lacústres», «Bósques»), que no estaban
  hechas, y «Eléctica» en Valoración Territorial.
- Percepción y Valoración Territorial tenían su propio estado vacío.

## Sin comprobar

Safari, Firefox, teléfono real, lectores de pantalla, PostgreSQL, la imagen de
producción y el envío real de correos.
