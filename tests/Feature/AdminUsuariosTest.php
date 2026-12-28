<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminUsuariosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SystemSeeder::class);
    }

    private function usuarioCon(string $rol, array $atributos = []): User
    {
        return User::factory()->create($atributos + [
            'role_id' => Role::where('nombre', $rol)->value('id'),
        ]);
    }

    /**
     * El nombre lo elige el propio usuario desde su perfil, así que no puede
     * terminar dentro de un contexto JavaScript en el panel del administrador.
     */
    public function test_el_nombre_de_usuario_no_puede_inyectar_javascript(): void
    {
        $admin = $this->usuarioCon('admin');

        $this->usuarioCon('equipo', ['name' => "'); alert(1); //"]);

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertOk();

        // Nunca aparece sin escapar.
        $response->assertDontSee("'); alert(1); //", false);

        // Aparece escapado en un data-*, que se lee vía dataset y no se evalúa.
        $response->assertSee('data-confirmar-titulo="¿Eliminar a &#039;); alert(1); //?"', false);

        // Y ya no queda ningún manejador inline donde pudiera interpolarse.
        $response->assertDontSee('onsubmit=', false);
    }

    /** Al borrar a un jefe sus zonas se quedan sin nadie que valide. */
    public function test_borrar_a_un_jefe_avisa_de_que_sus_zonas_quedan_sin_jefe(): void
    {
        $admin = $this->usuarioCon('admin');
        $this->usuarioCon('equipo');

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('Perderá el acceso a la aplicación. Esta acción')
            ->assertDontSee('sin jefe');

        $jefe = $this->usuarioCon('jefe_zona');
        $zona = fn (string $nombre) => Zona::create([
            'nombre' => $nombre, 'lugar_id' => DB::table('lugares')->value('id'), 'jefe_user_id' => $jefe->id,
        ]);

        $zona('Primera');
        $this->get('/admin/users')->assertSee('La zona que dirige se quedará sin jefe y nadie podrá validar sus matrices.');

        $zona('Segunda');
        $this->get('/admin/users')->assertSee('Las 2 zonas que dirige se quedarán sin jefe y nadie podrá validar sus matrices.');
    }

    public function test_un_usuario_operativo_no_entra_al_panel_de_usuarios(): void
    {
        $this->actingAs($this->usuarioCon('equipo'))
            ->get('/admin/users')
            ->assertForbidden();
    }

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

        foreach (['/admin/users', '/admin/users/' . $this->usuarioCon('equipo')->id . '/edit'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('Jefe de zona')->assertSee('Equipo de campo')
                ->assertDontSee('jefe_zona')->assertDontSee('Superadministrador');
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
}
