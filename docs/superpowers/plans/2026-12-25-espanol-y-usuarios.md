# Español en todo y gestión de usuarios — plan de implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** que no quede una frase en inglés a la vista, que los errores tengan salida, y que Usuarios no deje una zona sin jefe por accidente.

**Architecture:** `lang/es.json` y tres ficheros en `lang/es/` traducen lo que ya pasa por `__()`; un componente pinta las cinco páginas de error; la etiqueta de cada rol vive en el modelo `Role`.

**Tech Stack:** Laravel 12, Blade, Tailwind 3.4, PHPUnit.

Origen: `docs/AUDITORIA-UX-2026-12.md` §2, puntos 2.1, 2.2, 2.10, 2.11, 2.12 y
2.13, y la decisión del usuario del 24 de diciembre sobre el cambio de rol.
Los puntos 2.3 a 2.7, 2.9 y 2.15 van en la rama siguiente. Quedan fuera 2.8
(controles de escala) y 2.17 (portada pública): piden diseño y datos de contacto.

## Reglas

- Comentarios en español, solo donde el porqué no se vea en el código.
- Grises `gray-*`. Clases de Tailwind completas y literales.
- `package-lock.json` no entra en ningún commit. `npm run build` antes de probar.

---

### Task 1: Español en login, perfil, menú, paginación y correos

**Files:**
- Create: `lang/es.json`, `lang/es/auth.php`, `lang/es/passwords.php`, `lang/es/pagination.php`
- Modify: `resources/views/layouts/guest.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/admin/{dashboard,lugares/index,users/index}.blade.php`, `resources/views/operativo/dashboard.blade.php`
- Test: `tests/Feature/IdiomaTest.php`

- [ ] **Step 1: test que falla**

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class IdiomaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Una frase dentro de __() sin traducción sale en inglés y nada avisa.
     * Las que ya están en español no llevan __(): no hay otro idioma.
     */
    public function test_toda_frase_traducible_de_las_vistas_tiene_traduccion(): void
    {
        $revisadas = 0;

        foreach ([resource_path('views'), app_path()] as $carpeta) {
            foreach (File::allFiles($carpeta) as $fichero) {
                preg_match_all('/__\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/', $fichero->getContents(), $m, PREG_SET_ORDER);

                foreach ($m as $frase) {
                    $clave = stripslashes($frase[1] !== '' ? $frase[1] : $frase[2]);
                    $this->assertTrue(Lang::has($clave, 'es', false), "{$fichero->getRelativePathname()}: «{$clave}»");
                    $revisadas++;
                }
            }
        }

        $this->assertGreaterThan(30, $revisadas);
    }

    public function test_el_login_dice_donde_se_entra_y_falla_en_espanol(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(config('app.name'))
            ->assertSeeInOrder(['Correo electrónico', 'Contraseña', 'Recordarme', '¿Olvidaste tu contraseña?', 'Iniciar sesión'])
            ->assertDontSee('Log in');

        $this->from('/login')->post('/login', ['email' => 'nadie@example.com', 'password' => 'mala'])
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);
    }

    public function test_recuperar_la_contrasena_responde_y_escribe_en_espanol(): void
    {
        $this->post('/forgot-password', ['email' => 'nadie@example.com'])
            ->assertSessionHasErrors(['email' => 'No hay ninguna cuenta con ese correo.']);

        $correo = (new ResetPassword('token'))->toMail(User::factory()->create());
        $html   = (string) $correo->render();

        $this->assertSame('Restablecer la contraseña', $correo->subject);

        foreach (['Hello!', 'Regards', 'You are receiving', 'having trouble', 'All rights'] as $ingles) {
            $this->assertStringNotContainsString($ingles, $html);
        }
    }

    public function test_la_paginacion_sale_en_espanol(): void
    {
        $html = (string) (new LengthAwarePaginator(range(1, 10), 25, 10, 2))->links();
        $texto = preg_replace('/\s+/', ' ', strip_tags($html));

        $this->assertStringContainsString('Mostrando 11 a 20 de 25 resultados', $texto);
        $this->assertStringContainsString('Anterior', $texto);
        $this->assertStringNotContainsString('Previous', $html);
        $this->assertStringNotContainsString('Go to page', $html);
    }
}
```

- [ ] **Step 2:** `php artisan test --filter=IdiomaTest` → FAIL.

- [ ] **Step 3: traducciones**

`lang/es.json`:

```json
{
    "A new verification link has been sent to the email address you provided during registration.": "Te hemos enviado otro enlace de verificación al correo de tu cuenta.",
    "A new verification link has been sent to your email address.": "Te hemos enviado otro enlace de verificación a tu correo.",
    "All rights reserved.": "Todos los derechos reservados.",
    "Click here to re-send the verification email.": "Pulsa aquí para volver a enviar el correo de verificación.",
    "Confirm": "Confirmar",
    "Confirm Password": "Confirmar contraseña",
    "Current Password": "Contraseña actual",
    "Email": "Correo electrónico",
    "Email Password Reset Link": "Enviar enlace",
    "Ensure your account is using a long, random password to stay secure.": "Usa una contraseña larga y que no utilices en otros sitios.",
    "Forgot your password?": "¿Olvidaste tu contraseña?",
    "Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.": "Escribe tu correo y te enviaremos un enlace para elegir una contraseña nueva.",
    "Go to page :page": "Ir a la página :page",
    "Hello!": "¡Hola!",
    "If you did not create an account, no further action is required.": "Si no has creado una cuenta, no tienes que hacer nada.",
    "If you did not request a password reset, no further action is required.": "Si no has pedido restablecer la contraseña, no tienes que hacer nada.",
    "If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\ninto your web browser:": "Si el botón «:actionText» no funciona, copia esta dirección y pégala en tu navegador:",
    "Invalid signature.": "El enlace no es válido o ha caducado.",
    "Log Out": "Cerrar sesión",
    "Log in": "Iniciar sesión",
    "Name": "Nombre",
    "New Password": "Contraseña nueva",
    "Pagination Navigation": "Paginación",
    "Password": "Contraseña",
    "Please click the button below to verify your email address.": "Pulsa el botón para verificar tu correo.",
    "Profile": "Perfil",
    "Profile Information": "Datos del perfil",
    "Regards,": "Un saludo,",
    "Remember me": "Recordarme",
    "Resend Verification Email": "Volver a enviar el correo",
    "Reset Password": "Restablecer la contraseña",
    "Reset Password Notification": "Restablecer la contraseña",
    "Save": "Guardar",
    "Saved.": "Guardado.",
    "Showing": "Mostrando",
    "Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn't receive the email, we will gladly send you another.": "Antes de empezar, verifica tu correo con el enlace que te acabamos de enviar. Si no lo has recibido, te enviamos otro.",
    "This action is unauthorized.": "No tienes permiso para hacer esto.",
    "This is a secure area of the application. Please confirm your password before continuing.": "Confirma tu contraseña para continuar.",
    "This password reset link will expire in :count minutes.": "El enlace caduca en :count minutos.",
    "Update Password": "Cambiar la contraseña",
    "Update your account's profile information and email address.": "Cambia tu nombre y tu correo electrónico.",
    "Verify Email Address": "Verificar el correo",
    "Whoops!": "Algo ha fallado",
    "You are receiving this email because we received a password reset request for your account.": "Recibes este correo porque alguien pidió restablecer la contraseña de tu cuenta.",
    "Your email address is unverified.": "Tu correo no está verificado.",
    "of": "de",
    "results": "resultados",
    "to": "a"
}
```

(El test del paso 1 dice si alguna clave no coincide con la de la vista: se
corrige la clave, no la vista.)

`lang/es/auth.php`:

```php
<?php

return [
    'failed'   => 'El correo o la contraseña no son correctos.',
    'password' => 'La contraseña no es correcta.',
    'throttle' => 'Demasiados intentos. Vuelve a probar en :seconds segundos.',
];
```

`lang/es/passwords.php`:

```php
<?php

return [
    'reset'     => 'Tu contraseña se ha cambiado.',
    'sent'      => 'Te hemos enviado el enlace para cambiar la contraseña.',
    'throttled' => 'Espera un poco antes de volver a intentarlo.',
    'token'     => 'El enlace no es válido o ha caducado. Pide otro.',
    'user'      => 'No hay ninguna cuenta con ese correo.',
];
```

`lang/es/pagination.php`:

```php
<?php

return [
    'previous' => '&laquo; Anterior',
    'next'     => 'Siguiente &raquo;',
];
```

- [ ] **Step 4: vistas**

- Quitar el `__()` de las frases que ya están en español: `Panel de administración`, `Catálogo de Lugares Geográficos`, `Gestión de Usuarios`, `Mis Zonas Asignadas`.
- `layouts/guest.blade.php`: debajo del logo, dentro del mismo `<a href="/">`, `<span class="block text-center text-lg font-semibold text-gray-800">{{ config('app.name') }}</span>`; el `<a>` pasa a `class="block"`.
- `auth/login.blade.php`: antes del formulario, `<h1 class="mb-6 text-xl font-semibold text-gray-900">Iniciar sesión</h1>`.
- `components/application-logo.blade.php`: `alt="Logo"` → `alt=""` (el nombre ya va al lado). `layouts/navigation.blade.php`: `alt="Mi Logo"` → `alt="Ir al inicio"`.

- [ ] **Step 5:** `npm run build && php artisan test --filter="Idioma|Auth|Profile|Navegacion|AdminBusquedas"` → PASS.
- [ ] **Step 6:** commit `feat: login, perfil, menú, paginación y correos en español`.

---

### Task 2: Páginas de error con salida

**Files:**
- Create: `resources/views/components/pagina-error.blade.php`, `resources/views/errors/{403,404,419,500,503}.blade.php`
- Test: `tests/Feature/PaginasDeErrorTest.php`

- [ ] **Step 1: test que falla**

```php
<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PaginasDeErrorTest extends TestCase
{
    use RefreshDatabase;

    private function como(string $rol): static
    {
        $this->seed(SystemSeeder::class);

        return $this->actingAs(User::factory()->create(['role_id' => Role::where('nombre', $rol)->value('id')]));
    }

    public function test_sin_permiso_dice_por_que_y_deja_volver(): void
    {
        $this->como('equipo')->get('/admin/dashboard')
            ->assertForbidden()
            ->assertSee('No puedes entrar aquí')
            ->assertSee('No tienes permiso para acceder a esta sección')
            ->assertSee('href="' . route('dashboard') . '"', false)
            ->assertDontSee('Forbidden');
    }

    /** El mensaje de Laravel nombra la clase del modelo: no se enseña. */
    public function test_lo_que_no_existe_no_ensena_detalles_internos(): void
    {
        $this->como('admin')->get('/admin/users/999999/edit')
            ->assertNotFound()
            ->assertSee('Esta página no existe')
            ->assertDontSee('No query results');

        $this->get('/no-existe')->assertNotFound()->assertSee('Volver al inicio');
    }

    public function test_un_fallo_del_servidor_no_ensena_el_mensaje(): void
    {
        config(['app.debug' => false]);
        Route::get('/_revienta', fn () => throw new \RuntimeException('clave secreta'));

        $this->get('/_revienta')
            ->assertStatus(500)
            ->assertSee('Algo ha fallado')
            ->assertDontSee('clave secreta');
    }

    /** Volver atrás y reintentar es lo que arregla un formulario caducado. */
    public function test_las_demas_se_pintan(): void
    {
        foreach ([419 => 'La página ha caducado', 503 => 'Estamos en mantenimiento'] as $codigo => $titulo) {
            Route::get("/_error{$codigo}", fn () => abort($codigo));
            $this->get("/_error{$codigo}")->assertStatus($codigo)->assertSee($titulo);
        }
    }
}
```

- [ ] **Step 2:** correrlo → FAIL.

- [ ] **Step 3: componente y vistas**

`components/pagina-error.blade.php`:

```blade
@props(['codigo', 'titulo', 'boton' => true])

{{-- Una página de error. No consulta la base ni la sesión: puede ser justo lo
     que ha fallado. El botón lleva a /dashboard, que reparte según el rol y
     manda al login a quien no ha entrado. --}}
<x-guest-layout>
    <p class="text-sm font-semibold text-gray-500">Error {{ $codigo }}</p>
    <h1 class="mt-1 text-xl font-semibold text-gray-900">{{ $titulo }}</h1>
    <p class="mt-3 text-base text-gray-600">{{ $slot }}</p>

    @if($boton)
        <div class="mt-6">
            <x-boton :href="route('dashboard')">Volver al inicio</x-boton>
        </div>
    @endif
</x-guest-layout>
```

`errors/403.blade.php`:

```blade
<x-pagina-error codigo="403" titulo="No puedes entrar aquí">
    {{ __($exception->getMessage() ?: 'This action is unauthorized.') }}
</x-pagina-error>
```

`errors/404.blade.php`:

```blade
<x-pagina-error codigo="404" titulo="Esta página no existe">
    Puede que la dirección esté mal escrita o que se haya borrado lo que buscas.
</x-pagina-error>
```

`errors/419.blade.php`:

```blade
<x-pagina-error codigo="419" titulo="La página ha caducado">
    Has estado un rato sin actividad. Vuelve atrás, recarga la página y envía el formulario otra vez.
</x-pagina-error>
```

`errors/500.blade.php`:

```blade
<x-pagina-error codigo="500" titulo="Algo ha fallado">
    El error es nuestro, no tuyo. Vuelve a intentarlo en unos minutos; si se repite, avisa al administrador.
</x-pagina-error>
```

`errors/503.blade.php`:

```blade
<x-pagina-error codigo="503" titulo="Estamos en mantenimiento" :boton="false">
    La aplicación volverá en unos minutos.
</x-pagina-error>
```

El `__()` dinámico de la 403 no lo ve `IdiomaTest`: los mensajes propios ya están en español y los de Laravel que pueden llegar (`This action is unauthorized.`, `Invalid signature.`) están en `es.json`.

- [ ] **Step 4:** `npm run build && php artisan test --filter="PaginasDeError|Autorizacion|Permisos|AdminZonas|Idioma"` → PASS.
- [ ] **Step 5:** commit `feat: páginas de error en español y con salida`.

---

### Task 3: Usuarios, roles y menú del admin

**Files:**
- Modify: `app/Models/Role.php`, `app/Http/Controllers/Admin/UserController.php`, `resources/views/admin/users/{index,form}.blade.php`, `resources/views/admin/zonas/index.blade.php`, `resources/views/layouts/navigation.blade.php`
- Test: `tests/Feature/AdminUsuariosTest.php`, `tests/Feature/AdminZonasTest.php`

- [ ] **Step 1: tests que fallan**

En `AdminUsuariosTest`:

```php
    /** Sin esto, la zona se queda sin nadie que pueda validar. */
    public function test_no_se_le_quita_el_rol_a_quien_dirige_una_zona(): void
    {
        $jefe = $this->usuarioCon('jefe_zona');
        $zona = Zona::create([
            'nombre' => 'El Cajas', 'lugar_id' => DB::table('lugares')->value('id'), 'jefe_user_id' => $jefe->id,
        ]);
        $datos = fn (string $rol) => [
            'name' => 'Otro nombre', 'email' => $jefe->email, 'role_id' => Role::where('nombre', $rol)->value('id'),
        ];

        $this->actingAs($this->usuarioCon('admin'));

        $this->put(route('admin.users.update', $jefe), $datos('equipo'))
            ->assertSessionHasErrors(['role_id' => 'Dirige El Cajas. Asígnale antes otro jefe.']);
        $this->assertTrue($jefe->fresh()->esJefe());
        $this->assertNotSame('Otro nombre', $jefe->fresh()->name);

        // Lo demás se sigue pudiendo cambiar.
        $this->put(route('admin.users.update', $jefe), $datos('jefe_zona'))->assertSessionHasNoErrors();
        $this->assertSame('Otro nombre', $jefe->fresh()->name);

        $zona->update(['jefe_user_id' => null]);
        $this->put(route('admin.users.update', $jefe), $datos('equipo'))->assertSessionHasNoErrors();
        $this->assertTrue($jefe->fresh()->esEquipo());
    }

    public function test_los_roles_se_leen_con_su_nombre_y_no_con_su_codigo(): void
    {
        $this->actingAs($this->usuarioCon('admin'));

        foreach (['/admin/users', '/admin/users/create'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('Administrador')->assertSee('Jefe de zona')->assertSee('Equipo de campo')
                ->assertDontSee('jefe_zona');
        }
    }

    public function test_el_admin_no_ve_eliminar_en_su_propia_fila(): void
    {
        $admin = $this->usuarioCon('admin');
        $otro  = $this->usuarioCon('equipo');

        $this->actingAs($admin)->get('/admin/users')->assertOk()
            ->assertSee(route('admin.users.edit', $admin) . '"', false)
            ->assertDontSee('action="' . route('admin.users.destroy', $admin) . '"', false)
            ->assertSee('action="' . route('admin.users.destroy', $otro) . '"', false);
    }
```

En `AdminZonasTest`:

```php
    public function test_un_solo_miembro_va_en_singular(): void
    {
        $zona = Zona::create($this->datosZona());
        $zona->equipo()->attach($this->usuarioCon('equipo')->id, ['asignado_at' => now()]);

        $this->actingAs($this->admin)->get('/admin/zonas')->assertOk()
            ->assertSee('1 miembro')->assertDontSee('1 miembros');
    }

    /** El admin entra a una zona desde «Zonas»: la barra no debe perderlo. */
    public function test_dentro_de_una_zona_la_barra_marca_zonas(): void
    {
        $zona = Zona::create($this->datosZona());
        $html = $this->actingAs($this->admin)->get(route('operativo.zona.panel', $zona->id))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/border-indigo-600 text-gray-900">\s*Zonas\s*</', $html);
        $this->assertSame(1, substr_count($html, 'border-indigo-600 text-gray-900'));
    }
```

(Los atributos de la tabla `zona_equipo` y las URL, según el código real.)

- [ ] **Step 2:** correrlos → FAIL.

- [ ] **Step 3: código**

`Role`:

```php
    /** Cómo se llama el rol en pantalla; `nombre` es el código interno. */
    public function etiqueta(): string
    {
        return match ($this->nombre) {
            'admin'     => 'Administrador',
            'jefe_zona' => 'Jefe de zona',
            'equipo'    => 'Equipo de campo',
            default     => $this->nombre,
        };
    }
```

`UserController::update()`, tras `validate()`:

```php
        // Quien valida es el jefe con rol de jefe: quitárselo mientras dirige
        // una zona la deja sin nadie que pueda hacerlo.
        if ($user->esJefe() && Role::whereKey($validado['role_id'])->value('nombre') !== 'jefe_zona') {
            $zonas = $user->zonasComoJefe()->orderBy('nombre')->pluck('nombre');

            if ($zonas->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'role_id' => 'Dirige ' . $zonas->join(', ', ' y ') . '. '
                        . ($zonas->count() === 1 ? 'Asígnale' : 'Asígnales') . ' antes otro jefe.',
                ]);
            }
        }
```

con `use Illuminate\Validation\ValidationException;`.

`admin/users/index`: el filtro de rol usa `{{ $unRol->etiqueta() }}`; las tres insignias dicen `Administrador`, `Jefe de zona`, `Equipo de campo` y «Sin Rol» → `Sin rol`; el formulario de borrar va dentro de `@unless($user->is(auth()->user()))`. `admin/users/form`: `{{ $role->etiqueta() }}`.

`admin/zonas/index` (2 sitios): `{{ $zona->equipo_count }} {{ $zona->equipo_count === 1 ? 'miembro' : 'miembros' }}`.

`navigation`: la sección «Zonas» del admin, `'activa' => request()->routeIs('admin.zonas.*', 'operativo.*')`, con el comentario «Un admin entra a las pantallas de una zona desde aquí.»

- [ ] **Step 4:** suite entera → PASS.
- [ ] **Step 5:** commit `feat: Usuarios no deja una zona sin jefe y nombra los roles en claro`.

---

## Verificación en el navegador

Login (error incluido), recuperar contraseña, perfil, menú, 403 y 404 a 375 y
1280 px; paginación con más de diez usuarios; cambio de rol rechazado con su
mensaje junto al desplegable; barra del admin dentro de una zona.
