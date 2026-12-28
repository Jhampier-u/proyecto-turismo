<?php

namespace Tests\Feature;

use App\Models\Actividad;
use App\Models\Invitacion;
use App\Models\Organizacion;
use App\Models\SolicitudValidacion;
use App\Models\Tarea;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaClientes;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class IniciosTest extends TestCase
{
    use CreaClientes, CreaEvaluacionesValidadas, RefreshDatabase;

    private Organizacion $cliente;
    private User $jefe;
    private User $luis;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->travelTo('2027-01-05 15:00:00');
        $this->cliente = $this->cliente('GAD de Gualaceo');
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente, ['name' => 'Ana Jefa']);
        $this->luis    = $this->persona(User::ROL_EQUIPO, $this->cliente, ['name' => 'Luis Campo']);
        $this->zona    = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
        $this->zona->equipo()->attach($this->luis->id);
    }

    private function tarea(string $matriz, ?string $vence, ?string $nota = null, ?User $quien = null): Tarea
    {
        return Tarea::create(['zona_id' => $this->zona->id, 'matriz' => $matriz, 'user_id' => ($quien ?? $this->luis)->id, 'vence_el' => $vence, 'nota' => $nota]);
    }

    private function solicitud(string $matriz, string $estado, array $datos = []): SolicitudValidacion
    {
        return SolicitudValidacion::create($datos + ['zona_id' => $this->zona->id, 'matriz' => $matriz, 'user_id' => $this->luis->id,
            'estado' => $estado, 'resuelta_por_user_id' => $this->jefe->id]);
    }

    public function test_sin_nada_que_decir_no_se_pinta_ningun_bloque(): void
    {
        $this->actingAs($this->luis)->get('/mis-zonas')->assertOk()->assertSee('Empieza por aquí')
            ->assertDontSee('Mis tareas')->assertDontSee('Para corregir');
        $this->actingAs($this->jefe)->get('/mis-zonas')->assertOk()
            ->assertDontSee('Plazos próximos')->assertDontSee('Actividad del equipo')->assertDontSee('data-volver', false);
    }

    public function test_el_equipo_ve_sus_tareas_por_fecha_y_las_completadas_aparte(): void
    {
        $eva = $this->persona(User::ROL_EQUIPO, $this->cliente);
        $this->tarea('paisaje', null);
        $this->tarea('fet', '2027-01-20', 'Usa el censo.');
        $this->tarea('percepcion', '2027-01-02');
        $this->tarea('irritacion', '2027-01-06', quien: $eva);
        $this->tarea('fit', '2027-01-01');
        $this->fitCon($this->zona, 2.5);

        $pagina = $this->actingAs($this->luis)->get('/mis-zonas')->assertOk()->assertDontSee('Empieza por aquí')
            ->assertSeeInOrder(['Mis tareas', 'Percepción de la localidad', 'Atrasada 3 días', 'Factores extrínsecos', 'Para el 20/01/2027', 'Usa el censo.', 'Paisaje', 'Sin fecha', 'Completadas (1)', 'Factores intrínsecos', 'Validada']);
        $this->assertStringNotContainsString('Irritación turística', $pagina->getContent());
    }

    public function test_sigue_por_aqui_no_repite_una_tarea(): void
    {
        \App\Models\EvaluacionPaisaje::create(['zona_id' => $this->zona->id, 'user_id' => $this->luis->id]);
        $this->tarea('fet', null);
        $this->actingAs($this->luis)->get('/mis-zonas')->assertSee('Sigue por aquí');
        $this->tarea('paisaje', null);
        $this->get('/mis-zonas')->assertDontSee('Sigue por aquí')->assertSee('Paisaje');
    }

    public function test_lo_devuelto_sale_hasta_que_se_vuelve_a_pedir_o_se_valida(): void
    {
        $ver = fn () => $this->actingAs($this->luis)->get('/mis-zonas')->assertOk();

        $this->solicitud('paisaje', 'devuelta', ['comentario' => 'Falta el río.']);
        $ver()->assertSeeInOrder(['Para corregir', 'Paisaje', 'Ana Jefa', 'Falta el río.', 'Corregir']);

        // Retirar la nueva no borra lo que había que corregir.
        $nueva = $this->solicitud('paisaje', 'abierta');
        $ver()->assertDontSee('Para corregir');
        $nueva->update(['estado' => 'retirada']);
        $ver()->assertSee('Para corregir');

        $this->paisajeCon($this->zona, 3.0);
        $ver()->assertDontSee('Para corregir');
    }

    public function test_el_jefe_ve_solicitudes_plazos_y_actividad(): void
    {
        $this->solicitud('paisaje', 'abierta', ['mensaje' => 'Ya está.']);
        $this->tarea('fet', '2027-01-12');
        $this->tarea('percepcion', '2027-01-13');
        $this->tarea('fit', '2027-01-06');
        $this->fitCon($this->zona, 2.5);
        Actividad::create(['zona_id' => $this->zona->id, 'user_id' => $this->luis->id, 'matriz' => 'paisaje', 'nombre' => 'Paisaje', 'hecho' => 'pedida']);

        $pagina = $this->actingAs($this->jefe)->get('/mis-zonas')->assertOk()
            ->assertSeeInOrder(['Por validar', 'Ya está.', 'Plazos próximos', 'El Cajas, Luis Campo', 'Factores extrínsecos', 'Para el 12/01/2027', 'Actividad del equipo', 'Luis Campo pidió validar Paisaje']);
        // Ni lo que vence dentro de ocho días ni lo ya validado.
        $pagina->assertDontSee('Para el 13/01/2027')->assertDontSee('Para mañana');
    }

    public function test_el_admin_ve_actividad_e_invitaciones(): void
    {
        $admin = $this->persona(User::ROL_ADMIN, $this->cliente);
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertDontSee('Actividad reciente')->assertDontSee('Invitaciones pendientes');

        Actividad::create(['zona_id' => $this->zona->id, 'user_id' => $this->jefe->id, 'matriz' => 'fit', 'nombre' => 'FIT', 'hecho' => 'validada']);
        (new Invitacion(['organizacion_id' => $this->cliente->id, 'role_id' => User::ROL_JEFE, 'email' => 'nuevo@ejemplo.test']))->enlaceNuevo();
        $this->get('/admin/dashboard')->assertSee('Ana Jefa validó FIT')->assertSee('nuevo@ejemplo.test')->assertSee('+ Nueva zona');
    }

    public function test_el_superadmin_ve_el_uso_y_quien_necesita_atencion(): void
    {
        $solo = $this->cliente('Sin nadie');
        $this->persona(User::ROL_ADMIN, $this->cliente);
        $parado = $this->cliente('Parado');
        $this->persona(User::ROL_ADMIN, $parado);
        $parado->forceFill(['created_at' => now()->subDays(60)])->save();
        $fuera = $this->cliente('Suspendido');
        $fuera->forceFill(['activa' => false])->save();
        foreach ([$this->luis, $this->luis, $this->jefe] as $quien) {
            Actividad::create(['zona_id' => $this->zona->id, 'user_id' => $quien->id, 'matriz' => 'fit', 'nombre' => 'Matriz secreta', 'hecho' => 'editada']);
        }
        (new Invitacion(['organizacion_id' => $solo->id, 'role_id' => User::ROL_ADMIN, 'email' => 'marta@ejemplo.test']))->enlaceNuevo();

        $this->actingAs($this->persona(User::ROL_SUPERADMIN))->get('/plataforma')->assertOk()
            ->assertSeeInOrder(['3', 'Clientes activos', 'Necesita atención', 'Parado', 'Sin actividad en los últimos 30 días.', 'Sin nadie', 'Nadie lo administra todavía.', 'Uso por cliente', 'GAD de Gualaceo', 'ahora mismo, 2 personas en los últimos 30 días', 'marta@ejemplo.test', 'Sin nadie'])
            ->assertDontSee('Matriz secreta')->assertDontSee('Luis Campo')->assertDontSee('Suspendido');

        $this->actingAs($this->jefe)->get('/plataforma')->assertForbidden();
    }
}
