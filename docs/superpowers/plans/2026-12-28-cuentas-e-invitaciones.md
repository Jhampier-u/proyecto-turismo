# Bloque 2: cuentas e invitaciones

Diseño: `docs/superpowers/specs/2026-12-28-plan-clientes-y-cuentas-design.md`.

**Objetivo:** nadie entra sin invitación, cada persona pone su contraseña y los navegadores
nuevos piden un código.

## Decisiones

- **La cédula no se pide** (decidido el 28 de diciembre). Un solo campo, «Nombres completos».
- **Invitar:** superadmin → admins; admin → jefes (con zona, opcional); jefe → equipo de una
  zona suya. Reenviar cambia el enlace y anula el anterior. En la base va solo su huella.
- **Sin correo configurado, o si falla el envío,** se enseña el enlace a quien invita para que
  lo mande por otra vía. Entonces el correo no se da por confirmado.
- **El código está apagado** hasta poner `CODIGO_ACCESO=true`: encendido sin correo dejaría a
  todos fuera. Los admins y el superadmin tienen además códigos de respaldo.
- **Cuando hay contraseña correcta y navegador nuevo no se inicia sesión** hasta el código.
- El admin ya no pone contraseñas: quien la olvide usa «¿Olvidaste tu contraseña?».
- Una zona se puede crear sin jefe, para invitarlo después.
- **Fuera de este bloque:** la foto de perfil pasa al 4, que es donde se enseña el equipo, y
  las preferencias de avisos al 3.

## Tareas

1. Tablas, cifrado del teléfono, correo y bitácora.
2. Invitaciones y registro. Test: `InvitacionesTest`.
3. Entrar con usuario o correo, y código. Test: `CodigoAccesoTest`.
4. Mi cuenta. Test: `MiCuentaTest`.
