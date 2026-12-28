<?php

namespace Tests\Feature;

use App\Models\Organizacion;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

class MiEquipoTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private Organizacion $cliente;
    private User $jefe;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->cliente = $this->cliente('Uno');
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente);
        $this->zona    = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
    }

    public function test_el_jefe_anade_y_retira_a_una_persona(): void
    {
        $ana = $this->persona(User::ROL_EQUIPO, $this->cliente, ['name' => 'Ana']);
        $this->actingAs($this->jefe)->get('/mi-equipo')->assertOk()->assertSee('El Cajas')->assertSee('Ana');

        $this->post("/mi-equipo/{$this->zona->id}", ['user_id' => $ana->id])->assertSessionHasNoErrors();
        $this->post("/mi-equipo/{$this->zona->id}", ['user_id' => $ana->id])->assertSessionHasNoErrors();
        $this->assertSame([$ana->id], $this->zona->equipo()->pluck('users.id')->all());
        $this->actingAs($ana)->get("/operativo/zona/{$this->zona->id}")->assertOk();

        $this->actingAs($this->jefe)->delete("/mi-equipo/{$this->zona->id}/{$ana->id}");
        $this->actingAs($ana)->get("/operativo/zona/{$this->zona->id}")->assertForbidden();
    }

    public function test_solo_entra_gente_de_campo_de_su_organizacion(): void
    {
        $this->actingAs($this->jefe);
        $noValen = [
            $this->persona(User::ROL_JEFE, $this->cliente),
            $this->persona(User::ROL_ADMIN, $this->cliente),
            $this->persona(User::ROL_EQUIPO, $this->cliente('Otro')),
        ];
        foreach ($noValen as $persona) {
            $this->post("/mi-equipo/{$this->zona->id}", ['user_id' => $persona->id])
                ->assertSessionHasErrors('user_id', null, "zona{$this->zona->id}");
        }
        $this->assertSame(0, $this->zona->equipo()->count());
    }

    public function test_nadie_mas_elige_el_equipo(): void
    {
        $ana = $this->persona(User::ROL_EQUIPO, $this->cliente);
        $this->zona->equipo()->attach($ana->id);

        foreach ([$this->persona(User::ROL_JEFE, $this->cliente), $this->persona(User::ROL_ADMIN, $this->cliente), $ana] as $otro) {
            $this->actingAs($otro)->post("/mi-equipo/{$this->zona->id}", ['user_id' => $ana->id])->assertForbidden();
            $this->delete("/mi-equipo/{$this->zona->id}/{$ana->id}")->assertForbidden();
        }
        $this->assertSame(1, $this->zona->equipo()->count());
    }

    /** Editar la zona no puede llevarse por delante el equipo que eligió el jefe. */
    public function test_el_admin_edita_la_zona_sin_tocar_el_equipo(): void
    {
        $ana = $this->persona(User::ROL_EQUIPO, $this->cliente);
        $this->zona->equipo()->attach($ana->id);

        $this->actingAs($this->persona(User::ROL_ADMIN, $this->cliente))->put("/admin/zonas/{$this->zona->id}", [
            'nombre' => 'Nuevo nombre', 'lugar_id' => $this->zona->lugar_id, 'jefe_user_id' => $this->jefe->id, 'equipo' => [],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nuevo nombre', $this->zona->fresh()->nombre);
        $this->assertSame([$ana->id], $this->zona->equipo()->pluck('users.id')->all());
    }
}
