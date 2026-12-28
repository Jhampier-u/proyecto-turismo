# Bloque 1: clientes y permisos

Diseño: `docs/superpowers/specs/2026-12-28-plan-clientes-y-cuentas-design.md`.

**Objetivo:** cada cliente ve solo lo suyo; el admin asigna el jefe y el jefe, su equipo.

## Decisiones

- **Un solo filtro.** El trait `App\Models\Concerns\DeOrganizacion` (en `User`, `Zona` y
  `Lugar`) filtra toda consulta por la organización de quien ha entrado y la pone al crear.
  Las matrices cuelgan de la zona, y toda ruta de zona pasa por `PerteneceAZona`.
- **`Rule::exists` no pasa por los modelos**, así que las reglas que validan ids filtran a mano.
- **Sin organización no se ve la de nadie:** solo lo que tampoco tiene.
- **Superadmin = rol 4, sin organización.** No es admin: `/admin` le está cerrado.
- **La migración** crea la primera organización con todo lo existente y asciende solo a la
  cuenta de `ADMIN_EMAIL`. Producción no vuelve a ejecutar los seeders, así que el rol se
  crea ahí.
- **Soporte:** el admin abre el acceso 24 horas; el superadmin entra solo a mirar y queda
  anotado qué zonas vio.
- **Suspender un cliente** cierra la sesión de su gente y no borra nada. No hay borrado.
- Hasta el bloque 2, las cuentas se siguen creando con contraseña: los admins las crea el
  superadmin; jefes y equipo, el admin.

## Tareas

1. Migración, `Organizacion`, rol, trait y seeders. Test: `OrganizacionesTest`.
2. Reglas de validación y formularios del admin. Tests: `AdminZonasTest`, `AdminUsuariosTest`.
3. Clientes (`/plataforma/clientes`) y soporte. Test: `PlataformaTest`.
4. Mi equipo (`/mi-equipo`). Test: `MiEquipoTest`.
5. `AislamientoClientesTest`: recorre todas las rutas con ids de otro cliente y exige 403 o 404.
