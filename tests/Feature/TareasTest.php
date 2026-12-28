<?php

namespace Tests\Feature;

use App\Mail\Mensaje;
use App\Matrices\Producto\Catalogo;
use App\Matrices\Registro;
use App\Models\EvaluacionProducto;
use App\Models\Organizacion;
use App\Models\Tarea;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\Tareas;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaClientes;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class TareasTest extends TestCase
{
    use CreaClientes, CreaEvaluacionesValidadas, RefreshDatabase;

    private Organizacion $cliente;
    private User $jefe;
    private User $luis;
    private User $eva;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        // Ya es día 6 en el servidor, pero en Ecuador siguen en el 5.
        $this->travelTo('2027-01-06 03:00:00');
        $this->cliente = $this->cliente('GAD de Gualaceo');
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente, ['name' => 'Ana Jefa']);
        $this->luis    = $this->persona(User::ROL_EQUIPO, $this->cliente, ['name' => 'Luis Campo']);
        $this->eva     = $this->persona(User::ROL_EQUIPO, $this->cliente, ['name' => 'Eva Campo']);
        $this->zona    = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
        $this->zona->equipo()->attach([$this->luis->id, $this->eva->id]);
    }

    private function asignar(array $datos, ?User $quien = null)
    {
        return $this->actingAs($quien ?? $this->jefe)->post("/operativo/zona/{$this->zona->id}/tareas", $datos);
    }

    public function test_reparte_varias_matrices_de_los_dos_modulos_y_avisa_una_vez(): void
    {
        Mail::fake();
        $this->actingAs($this->jefe)->get("/operativo/zona/{$this->zona->id}/tareas")->assertOk()
            ->assertSee('Luis Campo')->assertSee('Paisaje')->assertSee(Catalogo::ENTRADAS[array_key_first(Catalogo::ENTRADAS)]['nombre'])
            ->assertDontSee('Inventario de recursos')->assertDontSee('Nadie: quitar la tarea');

        $producto = array_key_first(Catalogo::ENTRADAS);
        $this->asignar(['matrices' => ['paisaje', $producto], 'user_id' => $this->luis->id, 'vence_el' => '2027-01-05', 'nota' => 'Usa las fotos.'])
            ->assertSessionHasNoErrors()->assertSessionHas('success', '2 matrices asignadas a Luis Campo.');

        $this->assertSame(2, $this->luis->tareas()->count());
        $aviso = $this->luis->avisos()->sole();
        $this->assertSame('Ana Jefa te asignó 2 matrices en El Cajas, para el 05/01/2027.', $aviso->texto);
        $this->assertSame('Usa las fotos.', $aviso->detalle);
        Mail::assertSent(Mensaje::class, 1);

        $this->get("/operativo/zona/{$this->zona->id}")->assertSee('A cargo de Luis Campo, para hoy');
        $this->actingAs($this->luis)->get("/operativo/zona/{$this->zona->id}")->assertSee('A tu cargo, para hoy');
        $this->get("/operativo/zona/{$this->zona->id}/producto")->assertSee('A tu cargo, para hoy');
    }

    public function test_reasignar_cambia_de_manos_y_quitar_la_borra(): void
    {
        $this->asignar(['matrices' => ['paisaje', 'fit'], 'user_id' => $this->luis->id]);
        $this->asignar(['matrices' => ['paisaje'], 'user_id' => $this->eva->id])->assertSessionHas('success', 'Matriz asignada a Eva Campo.');

        $this->assertSame(['fit'], $this->luis->tareas()->pluck('matriz')->all());
        $this->assertSame(['paisaje'], $this->eva->tareas()->pluck('matriz')->all());
        $this->assertSame('Ya no está a tu cargo: Paisaje en El Cajas.', $this->luis->avisos()->latest('id')->value('texto'));

        $this->asignar(['matrices' => ['fit', 'fet'], 'user_id' => 'nadie'])->assertSessionHas('success', 'Tarea quitada.');
        $this->assertSame(1, Tarea::count());

        // Cambiar la fecha a la misma persona no le dice que ya no la tiene.
        $this->asignar(['matrices' => ['paisaje'], 'user_id' => $this->eva->id, 'vence_el' => '2027-01-20']);
        $this->assertSame(0, $this->eva->avisos()->where('tipo', 'tarea_menos')->count());
    }

    public function test_solo_el_jefe_de_la_zona_y_solo_entre_su_equipo(): void
    {
        $datos = ['matrices' => ['fit'], 'user_id' => $this->luis->id];
        foreach ([$this->luis, $this->persona(User::ROL_ADMIN, $this->cliente), $this->persona(User::ROL_JEFE, $this->cliente)] as $otro) {
            $this->asignar($datos, $otro)->assertForbidden();
            $this->get("/operativo/zona/{$this->zona->id}/tareas")->assertForbidden();
        }

        $fuera = $this->persona(User::ROL_EQUIPO, $this->cliente);
        $this->asignar(['user_id' => $fuera->id] + $datos)->assertSessionHasErrors('user_id');
        $this->asignar(['user_id' => $this->jefe->id] + $datos)->assertSessionHasErrors('user_id');
        $this->asignar(['matrices' => ['inventario']] + $datos)->assertSessionHasErrors('matrices.0');
        $this->asignar(['matrices' => [['fit']]] + $datos)->assertSessionHasErrors();
        $this->asignar(['matrices' => []] + $datos)->assertSessionHasErrors('matrices');
        $this->asignar(['vence_el' => '2027-01-04'] + $datos)->assertSessionHasErrors('vence_el');
        $this->assertSame(0, Tarea::count());
    }

    public function test_esta_hecha_mientras_todas_sus_evaluaciones_esten_validadas(): void
    {
        $varias = collect(Catalogo::ENTRADAS)->search(fn ($e) => $e['varias'] !== null);
        $crear  = fn (string $nombre, string $estado) => EvaluacionProducto::create(['zona_id' => $this->zona->id, 'user_id' => $this->luis->id,
            'matriz' => $varias, 'nombre' => $nombre, 'respuestas' => [], 'estado' => $estado]);
        $estado = fn (string $clave) => Tareas::conEstado(Tarea::with('zona')->where('matriz', $clave)->get())->sole()['estado'];

        $this->asignar(['matrices' => ['fit', $varias], 'user_id' => $this->luis->id]);
        $this->assertSame('pendiente', $estado('fit'));
        $this->assertSame('pendiente', $estado($varias));

        $this->fitCon($this->zona, 2.5);
        $crear('Uno', 'confirmado');
        $this->assertSame('hecha', $estado('fit'));
        $this->assertSame('hecha', $estado($varias));

        $crear('Dos', 'borrador');
        $this->assertSame('pendiente', $estado($varias));
    }

    public function test_los_plazos_se_dicen_con_el_dia_de_ecuador(): void
    {
        foreach ([null => 'Sin fecha', '2027-01-03' => 'Atrasada 2 días', '2027-01-04' => 'Atrasada 1 día', '2027-01-05' => 'Para hoy',
            '2027-01-06' => 'Para mañana', '2027-01-09' => 'Para el 09/01/2027'] as $fecha => $texto) {
            $tarea = new Tarea(['vence_el' => $fecha ?: null]);
            $this->assertSame($texto, $tarea->plazo());
            $this->assertSame(str_starts_with($texto, 'Atrasada'), $tarea->atrasada());
        }
    }

    public function test_quien_sale_del_equipo_o_cambia_de_rol_pierde_sus_tareas(): void
    {
        $this->asignar(['matrices' => ['fit'], 'user_id' => $this->luis->id]);
        $this->asignar(['matrices' => ['fet'], 'user_id' => $this->eva->id]);

        $this->delete("/mi-equipo/{$this->zona->id}/{$this->luis->id}");
        $this->assertSame([$this->eva->id], Tarea::pluck('user_id')->all());

        $this->actingAs($this->persona(User::ROL_ADMIN, $this->cliente))
            ->put("/admin/users/{$this->eva->id}", ['name' => 'Eva', 'email' => $this->eva->email, 'role_id' => User::ROL_JEFE])->assertSessionHasNoErrors();
        $this->assertSame(0, Tarea::count());
    }

    public function test_las_consultas_no_crecen_con_las_zonas(): void
    {
        $contar = function (): int {
            $tareas = Tarea::with('zona')->get();
            DB::flushQueryLog();
            DB::enableQueryLog();
            Tareas::conEstado($tareas);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $claves = array_keys(Registro::matrices() + Catalogo::ENTRADAS);
        $poner  = fn (Zona $z) => array_map(fn ($c) => Tarea::create(['zona_id' => $z->id, 'matriz' => $c, 'user_id' => $this->luis->id]), $claves);
        $poner($this->zona);
        $una = $contar();
        $poner($this->zonaDe($this->cliente, $this->jefe, 'Otra'));
        $this->assertSame($una, $contar());
    }
}
