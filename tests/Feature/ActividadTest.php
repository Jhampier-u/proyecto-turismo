<?php

namespace Tests\Feature;

use App\Matrices\Producto\Catalogo;
use App\Models\Actividad;
use App\Models\EvaluacionPaisaje;
use App\Models\EvaluacionProducto;
use App\Models\Involucrado;
use App\Models\Organizacion;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

class ActividadTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private Organizacion $cliente;
    private User $jefe;
    private User $luis;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->cliente = $this->cliente('GAD de Gualaceo');
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente, ['name' => 'Ana Jefa']);
        $this->luis    = $this->persona(User::ROL_EQUIPO, $this->cliente, ['name' => 'Luis Campo']);
        $this->zona    = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
    }

    private function hechos(): array
    {
        return Actividad::with('user')->orderBy('id')->get()->map(fn ($a) => "{$a->user->name} {$a->verbo()} {$a->nombre}")->all();
    }

    public function test_editar_validar_y_reabrir_dejan_su_linea(): void
    {
        $this->actingAs($this->luis);
        $paisaje = EvaluacionPaisaje::create(['zona_id' => $this->zona->id, 'user_id' => $this->luis->id]);
        $this->actingAs($this->jefe);
        $paisaje->fresh()->update(['estado' => 'confirmado']);
        $paisaje->fresh()->update(['estado' => 'borrador']);

        $this->assertSame(['Luis Campo editó Paisaje', 'Ana Jefa validó Paisaje', 'Ana Jefa reabrió Paisaje'], $this->hechos());
    }

    public function test_las_ediciones_seguidas_son_una_sola_linea(): void
    {
        $this->actingAs($this->luis);
        $actor = Involucrado::create(['zona_id' => $this->zona->id, 'nombre' => 'Alcaldía', 'orden' => 1]);
        $this->travel(2)->hours();
        $actor->fresh()->update(['nombre' => 'Municipio']);
        $actor->fresh()->save();
        $this->assertSame(['Luis Campo editó Involucrados turísticos'], $this->hechos());
        $this->assertTrue(Actividad::sole()->created_at->isSameMinute(now()));

        // Otra persona, y la misma al día siguiente, sí son líneas nuevas.
        $this->actingAs($this->jefe);
        $actor->fresh()->update(['nombre' => 'GAD']);
        $this->travel(13)->hours();
        $actor->fresh()->delete();
        $this->assertCount(3, $this->hechos());
    }

    public function test_guardar_sin_cambios_no_es_actividad_y_la_consola_tampoco(): void
    {
        $paisaje = EvaluacionPaisaje::create(['zona_id' => $this->zona->id]);
        $this->actingAs($this->luis);
        $paisaje->fresh()->save();
        $this->assertSame([], $this->hechos());
    }

    public function test_una_evaluacion_borrada_sigue_en_la_lista(): void
    {
        $clave = collect(Catalogo::ENTRADAS)->search(fn ($e) => $e['varias'] !== null);
        $this->actingAs($this->luis);
        EvaluacionProducto::create(['zona_id' => $this->zona->id, 'user_id' => $this->luis->id, 'matriz' => $clave, 'nombre' => 'Mirador', 'respuestas' => []])->delete();

        $nombre = Catalogo::ENTRADAS[$clave]['nombre'] . ': Mirador';
        $this->assertSame(["Luis Campo editó {$nombre}", "Luis Campo eliminó {$nombre}"], $this->hechos());
    }

    public function test_cada_quien_ve_solo_sus_zonas(): void
    {
        $ajeno = $this->cliente('Otro');
        $otra  = $this->zonaDe($this->cliente, $this->persona(User::ROL_JEFE, $this->cliente), 'Girón');
        $suya  = $this->zonaDe($ajeno, null, 'Ajena');
        foreach ([$this->zona, $otra, $suya] as $zona) {
            Actividad::create(['zona_id' => $zona->id, 'user_id' => $this->luis->id, 'matriz' => 'fit', 'nombre' => "Matriz de {$zona->nombre}", 'hecho' => 'editada']);
        }

        $this->actingAs($this->jefe)->get('/actividad')->assertOk()->assertSee('Matriz de El Cajas')->assertDontSee('Matriz de Girón')->assertDontSee('Matriz de Ajena');
        $this->get("/actividad?zona={$otra->id}")->assertDontSee('Matriz de Girón');

        $admin = $this->persona(User::ROL_ADMIN, $this->cliente);
        $this->actingAs($admin)->get('/actividad')->assertSee('Matriz de El Cajas')->assertSee('Matriz de Girón')->assertDontSee('Matriz de Ajena');
        $this->get("/actividad?zona={$otra->id}")->assertSee('Matriz de Girón')->assertDontSee('Matriz de El Cajas');

        $this->actingAs($this->luis)->get('/actividad')->assertForbidden();
        $this->actingAs($this->persona(User::ROL_SUPERADMIN))->get('/actividad')->assertForbidden();
    }
}
