<?php

namespace Tests\Feature;

use App\Mail\Mensaje;
use App\Models\Navegador;
use App\Models\User;
use App\Servicios\Acceso;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

class CodigoAccesoTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        config(['turismo.codigo_acceso' => true, 'mail.default' => 'smtp']);
        Mail::fake();
        $this->admin = $this->persona(User::ROL_ADMIN, $this->cliente('Uno'), ['email' => 'Marta@ejemplo.test', 'usuario' => 'marta']);
    }

    private function entrar(string $como = 'marta')
    {
        return $this->post('/login', ['email' => $como, 'password' => 'password']);
    }

    private function codigo(): string
    {
        return Mail::sent(Mensaje::class, fn ($m) => $m->codigo !== null)->last()->codigo;
    }

    private function salir(): void
    {
        $this->post('/logout');
        Auth::forgetGuards();
    }

    public function test_se_entra_con_el_usuario_o_con_el_correo(): void
    {
        config(['turismo.codigo_acceso' => false]);

        foreach (['marta', ' MARTA ', 'marta@ejemplo.test', 'Marta@ejemplo.test'] as $como) {
            $this->entrar($como)->assertRedirect(route('dashboard', absolute: false));
            $this->assertAuthenticatedAs($this->admin);
            $this->salir();
        }
        $this->post('/login', ['email' => 'marta', 'password' => 'mal'])->assertSessionHasErrors('email');
        $this->entrar('nadie')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_un_navegador_nuevo_pide_codigo_y_luego_lo_recuerda(): void
    {
        $this->entrar()->assertRedirect(route('codigo'));
        $this->assertGuest();
        $this->get('/admin/users')->assertRedirect(route('login'));
        $this->get('/codigo')->assertOk()->assertDontSee('Marta@ejemplo.test')->assertSee('@ejemplo.test');

        $codigo = $this->codigo();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $codigo);
        $this->post('/codigo', ['codigo' => $codigo === '000000' ? '000001' : '000000'])->assertSessionHasErrors('codigo');
        $this->assertGuest();

        $respuesta = $this->post('/codigo', ['codigo' => substr($codigo, 0, 3) . ' ' . substr($codigo, 3)])->assertRedirect(url('/admin/users'));
        $this->assertAuthenticatedAs($this->admin);
        $cookie = $respuesta->getCookie('navegador')->getValue();
        $this->assertDatabaseMissing('navegadores', ['huella' => $cookie]);
        $this->salir();

        $this->withCookie('navegador', $cookie);
        $this->entrar()->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($this->admin);
        $this->salir();

        // Es de esta cuenta, no del navegador entero.
        $this->persona(User::ROL_JEFE, null, ['usuario' => 'otra']);
        $this->entrar('otra')->assertRedirect(route('codigo'));

        $this->travel(Navegador::DIAS + 1)->days();
        $this->entrar()->assertRedirect(route('codigo'));
    }

    public function test_el_codigo_caduca_se_gasta_y_tiene_cinco_intentos(): void
    {
        $this->entrar();
        $codigo = $this->codigo();
        $malo   = $codigo === '111111' ? '222222' : '111111';

        $this->assertTrue(Acceso::codigoValido($this->admin, $codigo));
        $this->assertFalse(Acceso::codigoValido($this->admin, $codigo));

        $this->entrar();
        $codigo = $this->codigo();
        $malo   = $codigo === '111111' ? '222222' : '111111';
        for ($i = 0; $i < Acceso::INTENTOS; $i++) {
            $this->assertFalse(Acceso::codigoValido($this->admin, $malo));
        }
        $this->assertFalse(Acceso::codigoValido($this->admin, $codigo));

        $this->entrar();
        $codigo = $this->codigo();
        $this->travel(Acceso::MINUTOS + 1)->minutes();
        $this->assertFalse(Acceso::codigoValido($this->admin, $codigo));
    }

    public function test_pedir_otro_anula_el_anterior_y_hay_un_tope_por_hora(): void
    {
        $this->entrar();
        $primero = $this->codigo();
        $this->post('/codigo/reenviar')->assertSessionHas('status');
        if ($primero !== $this->codigo()) {
            $this->post('/codigo', ['codigo' => $primero])->assertSessionHasErrors('codigo');
        }

        for ($i = 0; $i < 6; $i++) {
            $this->entrar();
        }
        $this->assertCount(6, Mail::sent(Mensaje::class));
        $this->entrar()->assertRedirect(route('codigo'))->assertSessionHas('error');
    }

    public function test_un_codigo_de_respaldo_entra_una_vez(): void
    {
        [$codigo] = Acceso::codigosDeRespaldo($this->admin);
        $this->assertDatabaseMissing('codigos_respaldo', ['huella' => str_replace('-', '', $codigo)]);

        $this->entrar();
        $this->post('/codigo', ['codigo' => strtoupper($codigo)]);
        $this->assertAuthenticatedAs($this->admin);
        $this->assertSame(7, DB::table('codigos_respaldo')->count());
        $this->assertFalse(Acceso::codigoValido($this->admin, $codigo));
        $this->assertFalse(Acceso::codigoValido($this->persona(User::ROL_ADMIN), Acceso::codigosDeRespaldo($this->admin)[0]));
    }

    /** Una oficina entera sale a internet por la misma conexión. */
    public function test_los_intentos_de_una_persona_no_bloquean_a_otra(): void
    {
        $this->entrar();
        for ($i = 0; $i < 10; $i++) {
            $this->post('/codigo', ['codigo' => 'malo']);
        }
        $this->post('/codigo', ['codigo' => 'malo'])->assertStatus(429);

        session()->flush();
        $otra = $this->persona(User::ROL_JEFE, null, ['usuario' => 'otra']);
        $this->entrar('otra');
        $this->post('/codigo/reenviar')->assertSessionHas('status');
        $this->post('/codigo', ['codigo' => $this->codigo()])->assertRedirect();
        $this->assertAuthenticatedAs($otra);
    }

    public function test_sin_haber_puesto_la_contrasena_no_hay_pantalla_de_codigo(): void
    {
        $this->get('/codigo')->assertRedirect(route('login'));
        $this->post('/codigo', ['codigo' => '000000'])->assertRedirect(route('login'));
        $this->post('/codigo/reenviar')->assertRedirect(route('login'));
        Mail::assertNothingSent();
    }

    public function test_a_un_cliente_suspendido_no_se_le_manda_codigo(): void
    {
        $this->admin->organizacion->forceFill(['activa' => false])->save();

        $this->entrar()->assertSessionHasErrors('email');
        Mail::assertNothingSent();
    }
}
