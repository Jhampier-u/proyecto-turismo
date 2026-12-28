<?php

namespace Tests\Feature;

use App\Models\Organizacion;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

class PlataformaTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->super = $this->persona(User::ROL_SUPERADMIN);
    }

    public function test_crea_un_cliente_y_quien_lo_administra(): void
    {
        $this->actingAs($this->super);
        $this->get('/dashboard')->assertRedirect(route('plataforma.clientes.index'));
        $this->get('/plataforma/clientes')->assertOk()->assertSee('Todavía no hay clientes.');
        $this->get('/plataforma/clientes/create')->assertOk();

        $this->post('/plataforma/clientes', ['nombre' => 'GAD de Gualaceo', 'tipo' => 'cantonal', 'ruc' => '123'])
            ->assertSessionHasErrors(['ruc' => 'El RUC tiene 13 cifras.']);
        $this->post('/plataforma/clientes', ['nombre' => 'GAD de Gualaceo', 'tipo' => 'cantonal', 'ruc' => '0160000001001'])->assertSessionHasNoErrors();

        $cliente = Organizacion::sole();
        $this->get('/plataforma/clientes')->assertSee('Sin administrador');
        $this->post("/plataforma/clientes/{$cliente->id}/administradores", [
            'name' => 'Marta', 'email' => 'marta@ejemplo.test', 'password' => 'clave-larga-123', 'password_confirmation' => 'clave-larga-123',
        ])->assertSessionHasNoErrors();

        $marta = User::where('email', 'marta@ejemplo.test')->sole();
        $this->assertTrue($marta->esAdmin());
        $this->assertSame($cliente->id, $marta->organizacion_id);
        $this->get("/plataforma/clientes/{$cliente->id}")->assertOk()->assertSee('Marta');
        $this->get("/plataforma/clientes/{$cliente->id}/edit")->assertOk();
        $this->put("/plataforma/clientes/{$cliente->id}", ['nombre' => 'GAD de Gualaceo', 'tipo' => 'otro', 'ruc' => '0160000001001'])->assertSessionHasNoErrors();
        $this->assertSame('otro', $cliente->fresh()->tipo);
    }

    public function test_solo_el_superadmin_entra_y_el_no_entra_al_panel_de_un_cliente(): void
    {
        $cliente = $this->cliente('Uno');
        foreach ([User::ROL_ADMIN, User::ROL_JEFE, User::ROL_EQUIPO] as $rol) {
            $this->actingAs($this->persona($rol, $cliente))->get('/plataforma/clientes')->assertForbidden();
        }
        $this->actingAs($this->super)->get('/admin/users')->assertForbidden();
        $this->get('/mi-equipo')->assertForbidden();
        $this->get('/mis-zonas')->assertRedirect(route('plataforma.clientes.index'));
    }

    public function test_un_admin_no_puede_dar_el_rol_de_admin_ni_el_de_superadmin(): void
    {
        $cliente = $this->cliente('Uno');
        $admin   = $this->persona(User::ROL_ADMIN, $cliente);
        $jefe    = $this->persona(User::ROL_JEFE, $cliente);
        $this->actingAs($admin);

        foreach ([User::ROL_ADMIN, User::ROL_SUPERADMIN] as $rol) {
            $this->post('/admin/users', [
                'name' => 'X', 'email' => 'x@ejemplo.test', 'password' => 'clave-larga-123', 'password_confirmation' => 'clave-larga-123', 'role_id' => $rol,
            ])->assertSessionHasErrors('role_id');
            $this->put("/admin/users/{$jefe->id}", ['name' => 'X', 'email' => $jefe->email, 'role_id' => $rol])->assertSessionHasErrors('role_id');
        }

        // Ni quitarse el suyo y dejar al cliente sin quien lo administre.
        $this->put("/admin/users/{$admin->id}", ['name' => 'X', 'email' => $admin->email, 'role_id' => User::ROL_JEFE])->assertSessionHasErrors('role_id');
        $this->put("/admin/users/{$admin->id}", ['name' => 'X', 'email' => $admin->email, 'role_id' => User::ROL_ADMIN])->assertSessionHasNoErrors();
    }

    public function test_el_superadmin_solo_ve_una_zona_con_el_permiso_abierto_y_no_escribe(): void
    {
        $cliente = $this->cliente('Uno');
        $zona    = $this->zonaDe($cliente, $this->persona(User::ROL_JEFE, $cliente), 'El Cajas');
        $admin   = $this->persona(User::ROL_ADMIN, $cliente);
        $panel   = "/operativo/zona/{$zona->id}";

        $this->actingAs($this->super)->get($panel)->assertForbidden();
        $this->get("/plataforma/clientes/{$cliente->id}")->assertSee('El Cajas')->assertDontSee($panel);

        $this->actingAs($admin)->post('/admin/organizacion/soporte')->assertSessionHasNoErrors();
        $this->actingAs($this->super)->get($panel)->assertOk()->assertSee('puedes mirar, pero no guardar');
        $this->get("{$panel}/paisaje")->assertOk()->assertDontSee('Guardar borrador');
        $this->post("{$panel}/paisaje", [])->assertForbidden();
        $this->get("/plataforma/clientes/{$cliente->id}")->assertSee($panel);

        $this->actingAs($admin)->get('/admin/organizacion')->assertOk()->assertSee('Zonas vistas: El Cajas');
        $this->patch('/admin/organizacion/soporte');
        $this->actingAs($this->super)->get($panel)->assertForbidden();

        $this->actingAs($admin)->post('/admin/organizacion/soporte');
        $this->travel(25)->hours();
        $this->actingAs($this->super)->get($panel)->assertForbidden();
    }

    /** Se guardan en UTC: enseñadas así irían cinco horas por delante. */
    public function test_las_horas_se_ensenan_con_la_de_ecuador(): void
    {
        $this->travelTo('2026-12-29 02:30:00');
        $this->actingAs($this->persona(User::ROL_ADMIN, $this->cliente('Uno')))->post('/admin/organizacion/soporte');
        $this->get('/admin/organizacion')->assertSee('hasta el 29/12/2026 21:30')->assertSee('28/12/2026 21:30');
    }

    public function test_suspender_y_reactivar(): void
    {
        $cliente = $this->cliente('Uno');
        $this->actingAs($this->super)->patch("/plataforma/clientes/{$cliente->id}/estado", ['activa' => 0]);
        $this->assertFalse($cliente->fresh()->activa);
        $this->get("/plataforma/clientes/{$cliente->id}")->assertSee('Reactivar');
        $this->patch("/plataforma/clientes/{$cliente->id}/estado", ['activa' => 1]);
        $this->assertTrue($cliente->fresh()->activa);
    }
}
