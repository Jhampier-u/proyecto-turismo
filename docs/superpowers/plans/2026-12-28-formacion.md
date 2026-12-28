# Manuales y cursos

Bloque 6 de `specs/2026-12-28-plan-clientes-y-cuentas-design.md`. Rama: `formacion`.

## Decisiones

- **Una sección, «Formación»**, para todos los roles: guía, manuales, cursos y tutorías.
- **Guía rápida** para todos, una por rol. Es texto en la aplicación.
- **Manual y fichas de campo** en PDF, uno por matriz de Diagnóstico. Salen de `App\Matrices`: los
  mismos criterios, pesos y cortes con los que se calcula, sin una segunda copia. Van con la
  licencia (clave `documentacion`, sin marcar por defecto) y solo para las matrices contratadas.
  Producto no tiene manual mientras esté en desarrollo.
- **Documentos** que sube nuestro equipo: los de la biblioteca (para todos, o solo con el manual) y
  los materiales de un curso. Se descargan pasando por la aplicación, nunca con enlace directo.
- **Un curso es de un cliente.** Lo crea nuestro equipo, con sus sesiones. Quién va lo elige la
  administración del cliente: nosotros vemos solo a las personas inscritas.
- **Asistencia** por sesión. El certificado se emite cuando ha pasado la última sesión, a quien llega
  al mínimo (80 % si no se cambia).
- **El certificado guarda una copia de sus datos** (nombre, curso, horas, fechas): borrar la cuenta
  no lo invalida. Se comprueba sin cuenta en `/certificado`. Si tiene un error se anula y se emite
  otro.
- **Tutorías:** un mensaje a nuestro equipo, con respuesta en la campana y por correo. También con la
  licencia vencida. No lleva la cuenta de horas contratadas.
- Horas de las sesiones: se guardan como se escriben, en hora de Ecuador.

## Tareas

1. Tablas, modelos y clave `documentacion` en la licencia.
2. `Manual`: contenido por matriz, PDF del manual y de la ficha de campo. Guías por rol.
3. Cursos: alta, sesiones, inscripción, asistencia, materiales y avisos.
4. Certificados: emitir, anular, descargar y comprobar.
5. Tutorías y documentos de la biblioteca.
6. Tests: aislamiento entre clientes, licencia, cupo, asistencia mínima, certificados y descargas.
