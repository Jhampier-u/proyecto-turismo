# Plan general: clientes, cuentas, avisos, inicios y licencias

Estado: **propuesta, pendiente de aprobar.** Cada bloque tendrá después su plan de
tareas. Los precios no están aquí: el repositorio es público.

## Decidido

- **Dos niveles de administración.** *Superadmin* (nuestro equipo) crea clientes y
  licencias. *Admin* (uno o varios por cliente) invita a sus jefes y asigna sus zonas.
- **Invitación por enlace de un solo uso.** Ninguna contraseña viaja por correo.
- **Código por correo en navegadores nuevos**, y otra vez a los 30 días.
- **Primer mercado: municipios y parroquias.**

## Quién puede qué

| | Superadmin | Admin del cliente | Jefe de zona | Equipo |
|---|---|---|---|---|
| Crear clientes y licencias | Sí | – | – | – |
| Invitar | Admins | Jefes | Su equipo | – |
| Crear zonas y asignar jefe | – | Sí | – | – |
| Asignar el equipo de una zona | – | – | Sí, en las suyas | – |
| Llenar matrices | – | Sí, borradores | Sí | Sí, en sus zonas |
| Pedir validación | – | Sí | – | Sí |
| Validar o devolver | – | – | Sí | – |
| Ver las evaluaciones | Solo el avance | Todas las suyas | Sus zonas | Sus zonas |

Cambia respecto a hoy: el admin deja de elegir el equipo en el formulario de zona y de
crear cuentas con contraseña.

## Orden

| Bloque | Qué entrega | Necesita |
|---|---|---|
| 0. Producción | Web en línea, correo, fotos y copias | Cuentas externas |
| 1. Clientes y permisos | Cada cliente ve solo lo suyo | – |
| 2. Cuentas | Invitación, registro, código, Mi cuenta | 1; 0 para enviar de verdad |
| 3. Avisos y validaciones | Campana y solicitudes al jefe | 2 |
| 4. Inicios por rol | Pantallas de inicio nuevas | 3 |
| 5. Licencias | Módulos, límites y vencimientos | 1 |
| 6. Manuales y cursos | Biblioteca y tutorías | 5 |

Los clientes van primero porque invitaciones, avisos y licencias cuelgan de ellos:
añadirlos al final obligaría a rehacerlo todo. Los inicios van después de los avisos
porque se llenan con esos datos; antes solo podrían repetir cifras.

---

## Bloque 0. Producción

- Leer por qué fallan los despliegues de Render (desde el 8 de septiembre).
- Pasar web y base a planes de pago: la base gratuita caduca a los 30 días.
- **Correo por API HTTPS** (Resend o Brevo) y no por SMTP: Render bloquea SMTP en el plan
  gratuito. Hace falta un dominio propio para que no llegue a spam.
- Fotos en un almacenamiento externo y copia diaria de la base.
- Cambiar la contraseña de administración de producción.

**Terminado cuando:** una invitación real llega a un correo externo y una foto sobrevive
a un redespliegue.

## Bloque 1. Clientes y permisos

- Tabla `organizaciones`: nombre, tipo (parroquial, cantonal, provincial, universidad,
  consultora), RUC, contacto, estado. `organizacion_id` en usuarios, zonas y lugares; las
  provincias siguen siendo comunes.
- Rol nuevo `superadmin`. El admin actual pasa a serlo y los datos de hoy quedan en una
  primera organización: no se pierde nada.
- El filtro por cliente se aplica en un solo sitio, no en cada consulta. **Un test recorre
  todas las rutas con un usuario de otro cliente y exige 403 o 404.**
- «Mi equipo» para el jefe: ver, añadir y retirar personas de sus zonas.
- El superadmin ve avance y uso, no las respuestas. Para dar soporte, el admin del cliente
  le abre el acceso por un tiempo, y queda registrado.

## Bloque 2. Cuentas

**Invitación.** Correo, rol y zona. El enlace dura 72 horas, sirve una vez y se puede
reenviar o anular; en la base se guarda solo su huella. Estados: enviada, aceptada,
caducada, anulada. Si la persona ya tiene cuenta en ese cliente, se la asigna sin más.

**Registro**, solo desde el enlace: nombres, apellidos, usuario, correo (fijo, el
invitado), teléfono, cédula o pasaporte, cargo (opcional), contraseña y aceptación de
términos y privacidad. Abrir el enlace ya confirma el correo.

**Inicio de sesión.** Con correo o usuario. En un navegador nuevo, código de 6 cifras:
10 minutos, 5 intentos. Los admins tienen códigos de respaldo por si el correo falla.

**Mi cuenta.** Datos y foto; cambio de correo confirmado en el nuevo; contraseña;
navegadores recordados y cerrar las demás sesiones; preferencias de avisos.

**Cómo se protege cada dato**

| Dato | Protección |
|---|---|
| Contraseña | Huella irreversible: nadie puede leerla, tampoco nosotros |
| Enlaces y códigos | Huella y caducidad |
| Cédula | Cifrada, y en pantalla solo las 4 últimas cifras |
| Teléfono | Cifrado |
| Sesiones | Cifradas y solo por HTTPS |
| Invitar, entrar, cambiar permisos | Registro de quién, qué y cuándo |

La cédula se valida con su dígito verificador. **Conviene pedirla solo si tiene un uso
concreto** (certificados de los cursos, por ejemplo): la ley de protección de datos exige
justificar cada dato que se guarda.

**Cuentas actuales.** Siguen entrando; en el primer acceso se les piden los datos que falten.

## Bloque 3. Avisos y validaciones

Campana con contador, página «Avisos» y correo para lo importante, según preferencias.

| Aviso | A quién | Correo |
|---|---|---|
| Te asignaron o retiraron una zona | Jefe, equipo | Sí |
| Aceptaron tu invitación | Quien invitó | No |
| Piden validar una matriz | Jefe | Sí |
| Matriz validada o devuelta | Quien la pidió | Sí |
| Se reabrió una matriz validada | Equipo | No |
| La licencia vence en 60, 30 y 7 días | Admin, superadmin | Sí |

**Solicitud de validación.** El botón «Pedir validación» aparece con la matriz completa y
admite un mensaje. El jefe la ve en su bandeja y **valida o devuelve con un comentario**.
Solo puede haber una solicitud abierta por matriz.

## Bloque 4. Inicios por rol

Todo sale de datos que ya existen o que crean los bloques 1 a 3.

- **Superadmin:** clientes activos, licencias por vencer, uso por cliente, invitaciones.
- **Admin:** cifras, lo que necesita atención, avance por zona, comparación de resultados,
  actividad reciente e invitaciones pendientes, con accesos para invitar y crear zona.
- **Jefe:** bandeja «Por validar», avance de cada zona, su equipo (quién hizo qué y cuándo)
  y plazos próximos.
- **Equipo:** «Mis tareas» con fecha, lo devuelto con el comentario del jefe, y lo que ha
  completado.

Las listas de gestión que hoy se ven vacías (Lugares, Usuarios, Zonas) ganan resumen
arriba, filtros y, si no hay datos, el siguiente paso.

**Funciones nuevas, por prioridad**

1. **Tareas:** el jefe asigna una matriz a una persona con fecha límite.
2. **Actividad:** quién llenó, validó o reabrió cada matriz.
3. **Comparar zonas** en una tabla y un gráfico.
4. **Exportar a Excel** los resultados.
5. **Mapa** de zonas y recursos. Va al final: hoy no se guardan coordenadas.

## Bloque 5. Licencias

- Una licencia por cliente: herramientas incluidas, número de zonas y de personas, inicio y fin.
- Lo no contratado se ve con candado y una frase de para qué sirve. El bloqueo está en el
  servidor, no solo en el menú.
- «10 de 10» pasa a contar solo lo contratado, también en la ficha PDF.
- Vocación del territorio depende de FIT y FET: se activa al tener los dos.
- **Al vencer:** 30 días con aviso y todo funcionando; después, solo lectura y descarga.
  Nunca se borran datos por impago.
- Producto queda como «en desarrollo» para los clientes; el superadmin puede abrirlo a pilotos.
- El cobro empieza fuera de la aplicación (factura y transferencia), que es como paga un
  municipio. El pago con tarjeta se añade cuando haya clientes privados que lo pidan.

## Bloque 6. Manuales y cursos

- Biblioteca con guía rápida para todos, y manual metodológico y plantillas según licencia.
- Cursos: fechas, inscritos, asistencia, materiales y certificado PDF con código verificable.
- Solicitud de tutoría desde la aplicación, que avisa a nuestro equipo.

---

## Riesgos

- **Separar clientes toca casi todas las consultas.** Un olvido enseña datos ajenos; por
  eso el test de rutas es condición para cerrar el bloque 1.
- **Sin correo no entra nadie nuevo.** Los bloques se prueban en local con el correo en un
  registro, pero no se publican sin el bloque 0.
- **Repositorio público.** Conviene hacerlo privado antes de tener datos de clientes.
