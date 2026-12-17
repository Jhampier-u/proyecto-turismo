> **Este fichero se sobrescribe al empezar cada rama.** Guarda la bitácora de
> **una sola**, la que esté en curso. Antes de arrancar la siguiente, lo que
> merezca sobrevivir tiene que estar volcado en `docs/ESTADO-PROYECTO.md`, que
> es el documento que sí acumula.
>
> Los `*-report.md` de cada tarea sí se quedan, y son el detalle largo. Los
> `*.diff` y los `*-brief.md` no viajan: se derivan de `git diff` y de los
> planes de `docs/superpowers/plans/`, que ya están versionados.

# Progreso — Los cuatro errores de la auditoría de diciembre

Origen: `docs/AUDITORIA-UX-2026-12.md`, §1.
Rama: fix/errores-auditoria
Base de la rama: d86af0c
Suite en la base: 663 tests

Sin spec ni plan propios: son cuatro arreglos acotados que la auditoría ya
describe uno por uno. Cada uno con su test escrito antes y visto fallar
(5 rojos → 5 verdes), más un sexto para el inventario vacío.

## Hecho

- 1.1 `->except('show')` en los tres `Route::resource` del admin.
- 1.2 Fuera `DELETE /profile`, `ProfileController::destroy` y el parcial
  `delete-user-form`. Decisión: quitar, no restringir por rol, porque las
  cuentas ya las gestiona el admin. Salen 5 tests que probaban esa función.
- 1.3 Confirmación de borrar zona con nombre, matrices validadas y recursos del
  inventario (`withCount('inventarios')`). Texto en `data-confirmar`.
- 1.4 Etiqueta «Contenido Territorial (CT)» en la barra lateral de VT.

## Verificación

- `php artisan test`: 664/664 sobre la rama (663 + 6 − 5).
- Fusionada en `main` (merge `112fbc4`): 664/664 sobre el resultado fusionado.
