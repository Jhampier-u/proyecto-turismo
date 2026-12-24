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
}
