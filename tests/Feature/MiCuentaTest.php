<?php

namespace Tests\Feature;

use App\Mail\Mensaje;
use App\Models\Navegador;
use App\Models\User;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

class MiCuentaTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private User $jefe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $this->jefe = $this->persona(User::ROL_JEFE, $this->cliente('Uno'), ['email' => 'jefe@ejemplo.test', 'usuario' => 'jefe']);
    }

    public function test_cambia_sus_datos_pero_no_su_rol_ni_su_correo(): void
    {
        $this->actingAs($this->jefe)->patch('/profile', [
            'name' => 'Luis', 'usuario' => 'Luis.M', 'telefono' => '099', 'cargo' => 'Técnico',
            'email' => 'otro@ejemplo.test', 'role_id' => User::ROL_ADMIN, 'organizacion_id' => 99,
        ])->assertSessionHasNoErrors();

        $luis = $this->jefe->fresh();
        $this->assertSame(['Luis', 'luis.m', '099', 'Técnico', 'jefe@ejemplo.test', User::ROL_JEFE, $this->jefe->organizacion_id],
            [$luis->name, $luis->usuario, $luis->telefono, $luis->cargo, $luis->email, $luis->role_id, $luis->organizacion_id]);
        $this->get('/profile')->assertOk()->assertSee('Técnico')->assertDontSee('Códigos de respaldo');
    }

    public function test_el_correo_cambia_al_confirmarlo_en_el_nuevo(): void
    {
        $this->actingAs($this->jefe);
        $this->post('/profile/correo', ['email' => 'nuevo@ejemplo.test', 'current_password' => 'mal'])->assertSessionHasErrorsIn('correo', 'current_password');
        $this->post('/profile/correo', ['email' => 'Nuevo@ejemplo.test', 'current_password' => 'password'])->assertSessionHas('success');
        $this->assertSame('jefe@ejemplo.test', $this->jefe->fresh()->email);
        $enlace = Mail::sent(Mensaje::class)->last()->url;

        // Un enlace viejo no confirma otro correo pedido después: nadie ha
        // comprobado que ese sea suyo.
        $this->post('/profile/correo', ['email' => 'de-otra-persona@ejemplo.test', 'current_password' => 'password']);
        $this->get($enlace)->assertSessionHas('error');
        $this->assertSame('jefe@ejemplo.test', $this->jefe->fresh()->email);
        $this->post('/profile/correo', ['email' => 'nuevo@ejemplo.test', 'current_password' => 'password']);

        // El enlace es de esa cuenta y no se puede retocar.
        $this->get(str_replace('signature=', 'signature=0', $enlace))->assertForbidden();
        $this->actingAs($this->persona(User::ROL_JEFE))->get($enlace)->assertSessionHas('error');

        $this->actingAs($this->jefe->fresh())->get($enlace)->assertSessionHas('success');
        $this->assertSame('nuevo@ejemplo.test', $this->jefe->fresh()->email);
        Mail::assertSent(Mensaje::class, fn ($m) => $m->hasTo('jefe@ejemplo.test') && $m->asunto === 'Tu correo ha cambiado');
        $this->get($enlace)->assertSessionHas('error');
    }

    public function test_no_se_puede_tomar_el_correo_de_otra_persona(): void
    {
        $this->persona(User::ROL_EQUIPO, $this->cliente('Otro'), ['email' => 'Ajena@ejemplo.test']);

        $this->actingAs($this->jefe)->post('/profile/correo', ['email' => 'ajena@ejemplo.test', 'current_password' => 'password'])
            ->assertSessionHasErrorsIn('correo', 'email');
        Mail::assertNothingSent();
    }

    public function test_si_el_correo_no_sale_no_queda_nada_a_medias(): void
    {
        config(['mail.default' => 'log']);
        $this->actingAs($this->jefe)->post('/profile/correo', ['email' => 'nuevo@ejemplo.test', 'current_password' => 'password'])->assertSessionHas('error');
        $this->assertNull($this->jefe->fresh()->email_pendiente);
    }

    public function test_cambiar_la_contrasena_cierra_las_demas_sesiones(): void
    {
        $this->post('/login', ['email' => 'jefe', 'password' => 'password']);
        $this->get('/mis-zonas')->assertOk();
        $otraSesion = session()->all();
        Navegador::create(['user_id' => $this->jefe->id, 'huella' => 'viejo', 'nombre' => 'Chrome', 'expira_at' => now()->addDay()]);

        $this->put('/password', ['current_password' => 'password', 'password' => 'clave-nueva-123', 'password_confirmation' => 'clave-nueva-123'])->assertSessionHasNoErrors();
        Auth::forgetGuards();
        $this->get('/mis-zonas')->assertOk();
        $this->assertDatabaseMissing('navegadores', ['huella' => 'viejo']);
        $this->assertSame(1, Navegador::count());
        Mail::assertSent(Mensaje::class, fn ($m) => $m->asunto === 'Tu contraseña ha cambiado');

        session()->flush();
        Auth::forgetGuards();
        $this->withSession($otraSesion)->get('/mis-zonas')->assertRedirect(route('login'));
    }

    public function test_cerrar_las_demas_sesiones(): void
    {
        $this->post('/login', ['email' => 'jefe', 'password' => 'password']);
        $this->get('/mis-zonas')->assertOk();
        $otraSesion = session()->all();

        $this->post('/profile/sesiones', ['current_password' => 'mal'])->assertSessionHasErrorsIn('sesiones', 'current_password');
        $this->post('/profile/sesiones', ['current_password' => 'password'])->assertSessionHas('success');
        Auth::forgetGuards();
        $this->get('/mis-zonas')->assertOk();

        session()->flush();
        Auth::forgetGuards();
        $this->withSession($otraSesion)->get('/mis-zonas')->assertRedirect(route('login'));
        $this->post('/login', ['email' => 'jefe', 'password' => 'password']);
        $this->assertAuthenticated();
    }

    public function test_los_codigos_de_respaldo_son_de_los_administradores(): void
    {
        config(['turismo.codigo_acceso' => true]);
        $this->actingAs($this->jefe)->post('/profile/respaldo', ['current_password' => 'password'])->assertForbidden();

        $admin = $this->persona(User::ROL_ADMIN, $this->cliente('Dos'));
        $this->actingAs($admin)->post('/profile/respaldo', ['current_password' => 'mal'])->assertSessionHasErrorsIn('respaldo', 'current_password');
        $this->post('/profile/respaldo', ['current_password' => 'password']);
        $codigo = session('codigos')[0];
        $this->get('/profile')->assertSee($codigo);
        $this->get('/profile')->assertDontSee($codigo)->assertSee('Te quedan 8.');
        $this->assertSame(8, DB::table('codigos_respaldo')->count());
    }

    public function test_a_las_cuentas_anteriores_se_les_pide_lo_que_falta_una_vez(): void
    {
        $antigua = $this->persona(User::ROL_JEFE, $this->jefe->organizacion, ['usuario' => null, 'terminos_at' => null]);
        $this->actingAs($antigua)->get('/mi-equipo')->assertRedirect(route('cuenta.completar'));
        $this->patch('/profile', ['name' => 'X'])->assertRedirect(route('cuenta.completar'));
        $this->get('/completar-datos')->assertOk()->assertSee($antigua->name);

        $this->post('/completar-datos', ['name' => 'Rosa', 'usuario' => 'rosa'])->assertSessionHasErrors('terminos');
        $this->post('/completar-datos', ['name' => 'Rosa', 'usuario' => 'rosa', 'terminos' => '1'])->assertRedirect(url('/mi-equipo'));
        $this->get('/mi-equipo')->assertOk();
        $this->get('/completar-datos')->assertRedirect(route('dashboard'));
    }

    public function test_el_admin_corrige_un_correo_y_se_avisa_al_anterior(): void
    {
        $admin = $this->persona(User::ROL_ADMIN, $this->jefe->organizacion);
        $this->actingAs($admin);
        $datos = ['name' => 'Luis', 'role_id' => User::ROL_JEFE];

        $this->put("/admin/users/{$this->jefe->id}", $datos + ['email' => 'corregido@ejemplo.test', 'password' => 'impuesta-123', 'password_confirmation' => 'impuesta-123'])->assertSessionHasNoErrors();
        $this->assertSame('corregido@ejemplo.test', $this->jefe->fresh()->email);
        $this->assertTrue(password_verify('password', $this->jefe->fresh()->password));
        Mail::assertSent(Mensaje::class, fn ($m) => $m->hasTo('jefe@ejemplo.test'));

        // El propio se confirma en «Mi cuenta».
        $this->put("/admin/users/{$admin->id}", ['name' => 'Yo', 'role_id' => User::ROL_ADMIN, 'email' => 'otro@ejemplo.test'])->assertSessionHasErrors('email');
    }
}
