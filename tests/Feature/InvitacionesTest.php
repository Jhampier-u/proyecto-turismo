<?php

namespace Tests\Feature;

use App\Mail\Mensaje;
use App\Models\Invitacion;
use App\Models\Organizacion;
use App\Models\User;
use App\Servicios\Invitaciones;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

class InvitacionesTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private Organizacion $cliente;
    private User $admin;
    private User $jefe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->cliente = $this->cliente('GAD de Gualaceo');
        $this->admin   = $this->persona(User::ROL_ADMIN, $this->cliente);
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente);
    }

    private function conCorreo(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
    }

    private function enlaceEnviado(): string
    {
        return Mail::sent(Mensaje::class)->last()->url;
    }

    private function registro(array $cambios = []): array
    {
        return $cambios + [
            'name' => 'Ana Pérez', 'usuario' => 'Ana.Perez', 'telefono' => '0991234567',
            'password' => 'clave-larga-123', 'password_confirmation' => 'clave-larga-123', 'terminos' => '1',
        ];
    }

    private function salir(): void
    {
        $this->post('/logout');
        Auth::forgetGuards();
    }

    public function test_el_jefe_invita_y_la_persona_entra_en_su_zona(): void
    {
        $this->conCorreo();
        $zona = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
        $this->actingAs($this->jefe)->post("/mi-equipo/{$zona->id}/invitaciones", ['email' => 'Ana@Ejemplo.test'])
            ->assertSessionHasNoErrors()->assertSessionMissing('enlace');
        $this->get('/mi-equipo')->assertSee('ana@ejemplo.test')->assertSee('Vale hasta');

        $enlace = $this->enlaceEnviado();
        $this->assertDatabaseMissing('invitaciones', ['huella' => basename($enlace)]);
        $this->salir();

        $this->get($enlace)->assertOk()->assertSee('GAD de Gualaceo')->assertSee('El Cajas');
        $this->post($enlace, $this->registro(['email' => 'otro@ejemplo.test', 'role_id' => User::ROL_ADMIN]))->assertRedirect(route('dashboard'));

        $ana = User::where('email', 'ana@ejemplo.test')->sole();
        $this->assertAuthenticatedAs($ana);
        $this->assertSame([User::ROL_EQUIPO, $this->cliente->id, 'ana.perez', '0991234567'], [$ana->role_id, $ana->organizacion_id, $ana->usuario, $ana->telefono]);
        $this->assertNotNull($ana->email_verified_at);
        $this->assertNotNull($ana->terminos_at);
        $this->assertNotSame('0991234567', $ana->getRawOriginal('telefono'));
        $this->get('/mis-zonas')->assertOk()->assertSee('El Cajas');

        // Sirve una sola vez.
        $this->salir();
        $this->get($enlace)->assertStatus(410)->assertSee('ya no sirve');
        $this->post($enlace, $this->registro(['usuario' => 'otra']))->assertStatus(410);
        $this->assertSame(1, User::withoutGlobalScopes()->where('email', 'ana@ejemplo.test')->count());
    }

    public function test_un_enlace_caducado_anulado_o_reenviado_no_sirve(): void
    {
        $this->conCorreo();
        $this->actingAs($this->admin)->post('/admin/invitaciones', ['email' => 'jefa@ejemplo.test']);
        $primero    = $this->enlaceEnviado();
        $invitacion = Invitacion::sole();

        $this->post("/invitaciones/{$invitacion->id}/reenviar")->assertSessionHasNoErrors();
        $segundo = $this->enlaceEnviado();
        $this->salir();
        $this->get($primero)->assertStatus(410);
        $this->get($segundo)->assertOk();

        $this->travel(Invitacion::HORAS + 1)->hours();
        $this->get($segundo)->assertStatus(410);
        $this->actingAs($this->admin)->get('/admin/users')->assertSee('Caducada');

        $this->post("/invitaciones/{$invitacion->id}/reenviar");
        $tercero = $this->enlaceEnviado();
        $this->patch("/invitaciones/{$invitacion->id}/anular");
        $this->salir();
        $this->get($tercero)->assertStatus(410);
        $this->actingAs($this->admin)->post("/invitaciones/{$invitacion->id}/reenviar")->assertNotFound();
    }

    public function test_un_cliente_suspendido_no_admite_a_nadie(): void
    {
        $this->conCorreo();
        $this->actingAs($this->admin)->post('/admin/invitaciones', ['email' => 'jefa@ejemplo.test']);
        $this->salir();
        $this->cliente->forceFill(['activa' => false])->save();

        $this->get($this->enlaceEnviado())->assertStatus(410);
    }

    /** Sin correo configurado, o si falla, quien invita recibe el enlace. */
    public function test_si_el_correo_no_sale_se_ensena_el_enlace_y_el_correo_no_se_da_por_bueno(): void
    {
        $this->actingAs($this->admin)->post('/admin/invitaciones', ['email' => 'jefa@ejemplo.test'])->assertSessionHas('enlace');
        $enlace = session('enlace');
        $this->get('/admin/users')->assertSee($enlace);
        $this->get('/admin/users')->assertDontSee($enlace);
        $this->salir();
        $this->post($enlace, $this->registro())->assertRedirect();
        $this->assertNull(User::where('email', 'jefa@ejemplo.test')->sole()->email_verified_at);
        $this->salir();

        config(['mail.default' => 'smtp']);
        Mail::shouldReceive('to')->andThrow(new RuntimeException('sin conexión'));
        $this->actingAs($this->admin)->post('/admin/invitaciones', ['email' => 'otra@ejemplo.test'])->assertSessionHas('enlace');
    }

    public function test_el_jefe_invitado_recibe_la_zona_solo_si_sigue_libre(): void
    {
        $libre   = $this->zonaDe($this->cliente, null, 'Libre');
        $ocupada = $this->zonaDe($this->cliente, $this->jefe, 'Ocupada');
        $this->actingAs($this->admin);
        $this->post('/admin/invitaciones', ['email' => 'a@ejemplo.test', 'zona_id' => $ocupada->id])->assertSessionHasErrors('zona_id');

        $this->post('/admin/invitaciones', ['email' => 'a@ejemplo.test', 'zona_id' => $libre->id]);
        $a = session('enlace');
        $this->post('/admin/invitaciones', ['email' => 'b@ejemplo.test', 'zona_id' => $libre->id]);
        $b = session('enlace');

        $this->salir();
        $this->post($a, $this->registro(['usuario' => 'jefa.a']));
        $jefaA = Auth::id();
        $this->salir();
        $this->post($b, $this->registro(['usuario' => 'jefa.b']))->assertSessionHasNoErrors();
        $this->assertSame($jefaA, $libre->fresh()->jefe_user_id);
    }

    public function test_quien_ya_tiene_cuenta_entra_en_la_zona_sin_otra_invitacion(): void
    {
        $zona  = $this->zonaDe($this->cliente, $this->jefe);
        $ana   = $this->persona(User::ROL_EQUIPO, $this->cliente, ['email' => 'Ana@ejemplo.test']);
        $ajena = $this->persona(User::ROL_EQUIPO, $this->cliente('Otro'), ['name' => 'Persona Ajena']);
        $url   = "/mi-equipo/{$zona->id}/invitaciones";
        $this->actingAs($this->jefe);

        $this->post($url, ['email' => 'ana@ejemplo.test'])->assertSessionHasNoErrors();
        $this->assertTrue($zona->equipo()->whereKey($ana->id)->exists());

        // De otro cliente: ni se añade ni se dice quién es.
        $this->post($url, ['email' => $ajena->email])->assertSessionHasErrorsIn("invitar{$zona->id}", ['email' => 'Ese correo no se puede usar aquí. Prueba con otro.']);
        $this->post($url, ['email' => $this->admin->email])->assertSessionHasErrorsIn("invitar{$zona->id}", 'email');
        $this->assertSame(0, Invitacion::count());
    }

    public function test_una_cuenta_recoge_las_invitaciones_de_varias_zonas(): void
    {
        $una  = $this->zonaDe($this->cliente, $this->jefe, 'Una');
        $otra = $this->zonaDe($this->cliente, $this->jefe, 'Otra');
        $this->actingAs($this->jefe);
        $this->post("/mi-equipo/{$una->id}/invitaciones", ['email' => 'ana@ejemplo.test']);
        $this->post("/mi-equipo/{$una->id}/invitaciones", ['email' => 'ana@ejemplo.test']);
        $this->post("/mi-equipo/{$otra->id}/invitaciones", ['email' => 'ana@ejemplo.test']);
        $enlace = session('enlace');
        $this->assertSame(2, Invitacion::count());

        $this->salir();
        $this->post($enlace, $this->registro());
        $this->assertSame(['Otra', 'Una'], Auth::user()->zonasComoEquipo()->orderBy('nombre')->pluck('nombre')->all());
        $this->assertSame(0, Invitacion::withoutGlobalScopes()->pendientes()->count());
    }

    public function test_cada_rol_solo_invita_y_anula_lo_suyo(): void
    {
        $zona     = $this->zonaDe($this->cliente, $this->jefe);
        $otroJefe = $this->persona(User::ROL_JEFE, $this->cliente);
        $equipo   = $this->persona(User::ROL_EQUIPO, $this->cliente);
        $datos    = ['email' => 'x@ejemplo.test'];

        foreach ([$this->admin, $otroJefe, $equipo] as $quien) {
            $this->actingAs($quien)->post("/mi-equipo/{$zona->id}/invitaciones", $datos)->assertForbidden();
        }
        foreach ([$this->jefe, $equipo] as $quien) {
            $this->actingAs($quien)->post('/admin/invitaciones', $datos)->assertForbidden();
        }
        foreach ([$this->admin, $this->jefe] as $quien) {
            $this->actingAs($quien)->post("/plataforma/clientes/{$this->cliente->id}/invitaciones", $datos)->assertForbidden();
        }

        $this->actingAs($this->persona(User::ROL_SUPERADMIN))->post("/plataforma/clientes/{$this->cliente->id}/invitaciones", $datos);
        $deAdmin = Invitacion::sole();
        $this->actingAs($this->jefe)->post("/mi-equipo/{$zona->id}/invitaciones", ['email' => 'y@ejemplo.test']);
        $deEquipo = Invitacion::latest('id')->first();

        foreach ([$this->admin, $this->jefe, $equipo] as $quien) {
            $this->actingAs($quien)->patch("/invitaciones/{$deAdmin->id}/anular")->assertForbidden();
        }
        foreach ([$otroJefe, $equipo] as $quien) {
            $this->actingAs($quien)->patch("/invitaciones/{$deEquipo->id}/anular")->assertForbidden();
        }
        $this->actingAs($this->admin)->patch("/invitaciones/{$deEquipo->id}/anular")->assertSessionHas('success');
    }

    public function test_el_registro_pide_lo_necesario(): void
    {
        $this->actingAs($this->admin)->post('/admin/invitaciones', ['email' => 'jefa@ejemplo.test']);
        $enlace = session('enlace');

        // Con otra sesión abierta no se mezcla una cuenta con otra.
        $this->get($enlace)->assertOk()->assertSee('Ya hay una sesión abierta');
        $this->post($enlace, $this->registro())->assertRedirect($enlace);
        $this->salir();

        $this->persona(User::ROL_EQUIPO, $this->cliente('Otro'), ['usuario' => 'ocupado']);
        foreach ([
            'terminos' => ['terminos' => null], 'usuario' => ['usuario' => 'ocupado'],
            'password' => ['password_confirmation' => 'distinta'], 'name' => ['name' => ''],
        ] as $campo => $cambio) {
            $this->post($enlace, $this->registro($cambio))->assertSessionHasErrors($campo);
        }
        // Un usuario con arroba podría hacerse pasar por el correo de otra persona.
        $this->post($enlace, $this->registro(['usuario' => 'a@b.test']))->assertSessionHasErrors('usuario');
        $this->assertGuest();
        $this->get('/terminos')->assertOk();
        $this->get('/privacidad')->assertOk();
    }

    public function test_dos_envios_a_la_vez_crean_una_sola_cuenta(): void
    {
        $this->actingAs($this->admin)->post('/admin/invitaciones', ['email' => 'jefa@ejemplo.test']);
        $this->salir();
        $invitacion = Invitacion::withoutGlobalScopes()->sole();
        $datos      = ['name' => 'Jefa', 'usuario' => 'jefa', 'password' => 'clave-larga-123'];

        $this->assertNotNull(Invitaciones::aceptar($invitacion, $datos));
        $this->assertNull(Invitaciones::aceptar($invitacion, ['usuario' => 'jefa2'] + $datos));
    }

    public function test_lo_que_pasa_con_las_cuentas_queda_anotado(): void
    {
        $this->actingAs($this->admin)->post('/admin/invitaciones', ['email' => 'jefa@ejemplo.test']);
        $this->put("/admin/users/{$this->jefe->id}", ['name' => 'Luis', 'email' => $this->jefe->email, 'role_id' => User::ROL_EQUIPO])->assertSessionHasNoErrors();

        $this->get('/admin/organizacion')->assertOk()
            ->assertSee('Invitó a jefa@ejemplo.test como jefe de zona')->assertSee('Cambió el rol de Luis a equipo de campo');
        $this->actingAs($this->persona(User::ROL_ADMIN, $this->cliente('Otro')))->get('/admin/organizacion')->assertDontSee('jefa@ejemplo.test');
    }
}
