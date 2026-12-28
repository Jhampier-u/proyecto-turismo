<?php

namespace Tests\Feature;

use App\Http\Middleware\Licenciada;
use App\Mail\Mensaje;
use App\Matrices\Producto\Catalogo;
use App\Matrices\Registro;
use App\Models\Aviso;
use App\Models\Bitacora;
use App\Models\EvaluacionPaisaje;
use App\Models\Invitacion;
use App\Models\Licencia;
use App\Models\Organizacion;
use App\Models\SolicitudValidacion;
use App\Models\Tarea;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\EstadoProducto;
use App\Servicios\EstadoZona;
use App\Servicios\FichaProducto;
use App\Servicios\FichaZona;
use App\Servicios\Licencias;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreaClientes;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class LicenciasTest extends TestCase
{
    use CreaClientes, CreaEvaluacionesValidadas, RefreshDatabase;

    private Organizacion $cliente;
    private User $super;
    private User $admin;
    private User $jefe;
    private User $luis;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->travelTo('2027-03-10 15:00:00');
        $this->cliente = $this->cliente('GAD de Gualaceo');
        $this->super   = $this->persona(User::ROL_SUPERADMIN);
        $this->admin   = $this->persona(User::ROL_ADMIN, $this->cliente);
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente);
        $this->luis    = $this->persona(User::ROL_EQUIPO, $this->cliente);
        $this->zona    = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
        $this->zona->equipo()->attach($this->luis);
    }

    private function licencia(array $datos = [], ?Organizacion $cliente = null): Licencia
    {
        $licencia = ($cliente ?? $this->cliente)->licencia()->create($datos + [
            'herramientas' => ['paisaje'], 'inicio' => '2027-01-01', 'fin' => '2027-12-31',
        ]);
        foreach ([$this->cliente, $this->admin, $this->jefe, $this->luis, $this->zona] as $modelo) {
            $modelo->unsetRelations();
        }

        return $licencia;
    }

    private function vence(string $fin): Licencia
    {
        return $this->licencia(['fin' => $fin, 'herramientas' => array_keys(Licencia::herramientasDisponibles())]);
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + ['plan' => 'Cantón', 'herramientas' => ['fit', 'fet'], 'max_zonas' => 5, 'max_personas' => 25, 'inicio' => '2027-03-10', 'fin' => '2028-03-09'];
    }

    // ── Ponerla ──────────────────────────────────────────────────────────────

    public function test_nuestro_equipo_pone_y_cambia_la_licencia(): void
    {
        $url = "/plataforma/clientes/{$this->cliente->id}/licencia";
        $this->actingAs($this->super)->get("/plataforma/clientes/{$this->cliente->id}")->assertSee('Sin licencia')->assertSee($url);
        $this->get($url)->assertOk()->assertSee('value="2028-03-09"', false);

        $this->put($url, $this->datos())->assertSessionHasNoErrors();
        $licencia = Licencia::sole();
        $this->assertSame([['fit', 'fet'], 5, 25, '2028-03-09'], [$licencia->herramientas, $licencia->max_zonas, $licencia->max_personas, $licencia->fin->toDateString()]);
        $this->assertSame('Licencia hasta el 09/03/2028: 2 herramientas, 5 zonas, 25 personas', Bitacora::latest('id')->value('texto'));
        $this->get("/plataforma/clientes/{$this->cliente->id}")->assertSee('Vale hasta el 09/03/2028')->assertSee('1 de 5')->assertSee('3 de 25');
        $this->get('/plataforma/clientes')->assertSee('Hasta el 09/03/2028');

        $this->put($url, $this->datos(['max_zonas' => '', 'max_personas' => null]))->assertSessionHasNoErrors();
        $this->assertSame([null, null], [Licencia::sole()->max_zonas, Licencia::sole()->max_personas]);
    }

    public function test_lo_que_no_vale_no_se_guarda(): void
    {
        $this->actingAs($this->super);
        foreach ([
            'herramientas'   => ['herramientas' => []],
            'herramientas.0' => ['herramientas' => ['inventada']],
            'max_zonas'      => ['max_zonas' => 0],
            'max_personas'   => ['max_personas' => 'muchas'],
            'fin'            => ['fin' => '2027-03-09'],
        ] as $campo => $malo) {
            $this->put("/plataforma/clientes/{$this->cliente->id}/licencia", $this->datos($malo))->assertSessionHasErrors($campo);
        }
        $this->assertSame(0, Licencia::count());

        $this->actingAs($this->admin)->put("/plataforma/clientes/{$this->cliente->id}/licencia", $this->datos())->assertForbidden();
    }

    // ── Herramientas ─────────────────────────────────────────────────────────

    public function test_el_servidor_cierra_todas_las_rutas_de_lo_no_contratado(): void
    {
        $this->licencia();
        $panel    = route('operativo.zona.panel', $this->zona->id);
        $cerradas = [];

        foreach (Route::getRoutes() as $ruta) {
            if (! str_starts_with($ruta->uri(), 'operativo/zona/{zona}') || str_contains($ruta->uri(), '{solicitud}')) {
                continue;
            }
            $matrices = in_array('matriz', $ruta->parameterNames(), true) ? ['fit', array_key_first(Catalogo::ENTRADAS)] : [''];

            foreach ($matrices as $matriz) {
                if ($matriz === 'fit' && str_contains($ruta->uri(), 'producto/')) {
                    continue;
                }
                $url    = '/' . strtr($ruta->uri(), ['{zona}' => $this->zona->id, '{matriz}' => $matriz, '{evaluacion?}' => '1', '{evaluacion}' => '1', '{actor}' => '1', '{sitio}' => '1', '{inventario}' => '1']);
                $abierta = $matriz === '' && preg_match('/^operativo\.(zona|tareas|inventarios|evaluacion_paisaje)\./', $ruta->getName());

                foreach (array_diff($ruta->methods(), ['HEAD']) as $metodo) {
                    $respuesta = $this->actingAs($this->jefe)->call($metodo, $url);
                    $cerrada   = $respuesta->isRedirect($panel) && preg_match('/licencia|en desarrollo/', (string) session('error'));
                    $this->assertSame(! $abierta, (bool) $cerrada, "{$metodo} {$url}");
                    $cerradas[] = $cerrada;
                    session()->flush();
                }
            }
        }
        $this->assertGreaterThan(40, count(array_filter($cerradas)));
    }

    public function test_tampoco_se_resuelve_una_solicitud_ni_la_ve_soporte(): void
    {
        $this->licencia();
        $solicitud = SolicitudValidacion::create(['zona_id' => $this->zona->id, 'matriz' => 'fit', 'clave_abierta' => 'x', 'user_id' => $this->luis->id]);

        $this->actingAs($this->jefe)->get('/por-validar')->assertDontSee('Factores intrínsecos');
        $this->patch("/operativo/zona/{$this->zona->id}/solicitudes/{$solicitud->id}/devolver", ['comentario' => 'No'])->assertSessionHas('error');
        $this->assertTrue($solicitud->refresh()->abierta());

        $this->actingAs($this->admin)->post('/admin/organizacion/soporte');
        $this->actingAs($this->super)->get("/operativo/zona/{$this->zona->id}/evaluacion-fit")->assertRedirect("/operativo/zona/{$this->zona->id}");
    }

    public function test_solo_cuenta_y_ensena_lo_contratado(): void
    {
        $this->fitCon($this->zona, 2.0);
        $this->paisajeCon($this->zona, 3.0);
        $this->licencia();

        $esperado = ['hechas' => 1, 'borradores' => 0, 'sin_empezar' => 0, 'total' => 1];
        $this->assertSame($esperado, (new EstadoZona($this->zona, $this->jefe))->desglose());
        $this->assertSame($esperado, EstadoZona::progresoDe(collect([$this->zona]))[$this->zona->id]);
        $this->assertSame(0, EstadoProducto::progresoDe(collect([$this->zona]))[$this->zona->id]['total']);

        $ficha = FichaZona::datos($this->zona);
        $this->assertSame([['paisaje'], []], [array_column($ficha['secciones'], 'clave'), $ficha['pendientes']]);
        $this->assertSame([], FichaProducto::datos($this->zona, $this->jefe)['pendientes']);

        $this->actingAs($this->jefe)->get("/operativo/zona/{$this->zona->id}")->assertOk()
            ->assertSee('No incluida')->assertSee(Registro::ENTRADAS['fit']['sirve'])->assertSee('En desarrollo')
            ->assertDontSee('Resultado pendiente')->assertDontSee("zona/{$this->zona->id}/evaluacion-fit")->assertDontSee("zona/{$this->zona->id}/producto");
        $this->get('/mis-zonas')->assertOk()->assertSee('Diagnóstico: 1 de 1')->assertDontSee('Producto:');
        $this->get("/operativo/zona/{$this->zona->id}/ficha.pdf")->assertOk();
        $this->get("/operativo/zona/{$this->zona->id}/resultados.xlsx")->assertOk();
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->assertSee('1 / 1')->assertDontSee('/producto');
        $this->get('/admin/zonas?avance=terminada')->assertSee('El Cajas');
    }

    public function test_las_listas_empezadas_que_no_estan_contratadas_no_cuentan(): void
    {
        $this->zona->involucrados()->create(['nombre' => 'Actor']);
        $this->licencia();

        $this->assertSame(0, EstadoZona::progresoDe(collect([$this->zona]))[$this->zona->id]['borradores']);
        $this->assertSame(0, (new EstadoZona($this->zona, $this->jefe))->desglose()['borradores']);
    }

    public function test_la_vocacion_viene_con_fit_y_fet(): void
    {
        $con = fn (array $h) => (new Licencia(['herramientas' => $h]))->incluye('vtt');
        $this->assertSame([false, false, true], [$con(['fit']), $con(['fet']), $con(['fit', 'fet'])]);
        $this->assertTrue((new Licencia(['herramientas' => ['fit']]))->incluye('inventario'));

        $producto = array_key_first(Catalogo::ENTRADAS);
        $this->assertFalse((new Licencia(['herramientas' => ['fit']]))->incluye($producto));
        $this->assertTrue((new Licencia(['herramientas' => ['producto']]))->incluye($producto));
    }

    public function test_comparar_y_repartir_dejan_fuera_lo_no_contratado(): void
    {
        $otra = $this->zonaDe($this->cliente, $this->jefe, 'Girón');
        foreach ([$this->zona, $otra] as $zona) {
            $this->fitCon($zona, 2.0);
            $this->paisajeCon($zona, 3.0);
        }
        foreach (['fit', 'paisaje'] as $matriz) {
            Tarea::create(['zona_id' => $this->zona->id, 'matriz' => $matriz, 'user_id' => $this->luis->id]);
        }
        $this->licencia();

        $this->actingAs($this->jefe)->get('/comparar')->assertOk()->assertSee('Paisaje')->assertDontSee('Factores intrínsecos')->assertDontSee('Producto');
        $this->get('/comparar.xlsx')->assertOk();
        $this->get("/operativo/zona/{$this->zona->id}/tareas")->assertOk()->assertSee('value="paisaje"', false)->assertDontSee('value="fit"', false);
        $this->post("/operativo/zona/{$this->zona->id}/tareas", ['matrices' => ['fit'], 'user_id' => $this->luis->id])->assertSessionHasErrors('matrices.0');
        $this->actingAs($this->luis)->get('/mis-zonas')->assertOk()->assertDontSee('Factores intrínsecos');
    }

    public function test_sin_licencia_no_hay_limites(): void
    {
        $this->assertSame(count(Registro::matrices()), (new EstadoZona($this->zona, $this->jefe))->desglose()['total']);
        $this->actingAs($this->jefe)->get("/operativo/zona/{$this->zona->id}/producto")->assertOk();
        $this->actingAs($this->admin)->get('/admin/zonas/create')->assertOk();
        $this->get('/admin/organizacion')->assertOk()->assertDontSee('Licencia');
    }

    // ── Límites ──────────────────────────────────────────────────────────────

    public function test_no_se_pasa_de_las_zonas_contratadas(): void
    {
        $this->licencia(['max_zonas' => 2]);
        $nueva = ['nombre' => 'Girón', 'lugar_id' => $this->zona->lugar_id];

        $this->actingAs($this->admin)->post('/admin/zonas', $nueva)->assertSessionHas('success');
        $this->post('/admin/zonas', ['nombre' => 'Otra'] + $nueva)->assertSessionHas('error');
        $this->get('/admin/zonas/create')->assertRedirect('/admin/zonas');
        $this->assertSame(2, Zona::count());

        // Las que ya tiene se siguen editando.
        $this->put("/admin/zonas/{$this->zona->id}", ['nombre' => 'Cajas'] + $nueva)->assertSessionHas('success');
    }

    public function test_no_se_pasa_de_las_personas_contratadas(): void
    {
        Mail::fake();
        $this->licencia(['max_personas' => 4]);
        $invitar = fn (string $email) => $this->actingAs($this->admin)->post('/admin/invitaciones', ['email' => $email]);

        $invitar('ana@ejemplo.test')->assertSessionHasNoErrors();
        // La misma persona no ocupa otra plaza.
        $invitar('ana@ejemplo.test')->assertSessionHasNoErrors();
        $invitar('eva@ejemplo.test')->assertSessionHasErrors('email');
        $this->actingAs($this->super)->post("/plataforma/clientes/{$this->cliente->id}/invitaciones", ['email' => 'otro@ejemplo.test'])->assertSessionHasErrors('email');
        $this->assertSame(1, Invitacion::count());

        // Caducada deja sitio, y reenviarla lo vuelve a pedir.
        $this->travel(Invitacion::HORAS + 1)->hours();
        $invitar('eva@ejemplo.test')->assertSessionHasNoErrors();
        $ana = Invitacion::where('email', 'ana@ejemplo.test')->sole();
        $this->post("/invitaciones/{$ana->id}/reenviar")->assertSessionHas('error');
        $this->assertTrue($ana->refresh()->caducada());
    }

    public function test_los_limites_de_un_cliente_no_cuentan_lo_de_otro(): void
    {
        $this->licencia(['max_zonas' => 2, 'max_personas' => 4]);
        $otro = $this->cliente('Otro');
        $this->zonaDe($otro);
        $this->persona(User::ROL_JEFE, $otro);
        (new Invitacion(['organizacion_id' => $otro->id, 'role_id' => User::ROL_JEFE, 'email' => 'ajeno@ejemplo.test']))->enlaceNuevo();

        foreach ([$this->super, $this->admin] as $quien) {
            $this->actingAs($quien);
            $this->assertTrue($this->cliente->fresh()->cabeOtraZona());
            $this->assertTrue($this->cliente->fresh()->cabeOtraPersona());
        }
    }

    // ── Vencer ───────────────────────────────────────────────────────────────

    public function test_los_dias_justos(): void
    {
        $fin = $this->vence('2027-03-10');

        // Las 04:00 UTC del 11 son todavía las 23:00 del 10 en Ecuador.
        foreach ([
            '2027-03-11 04:00:00' => [false, false],
            '2027-03-11 06:00:00' => [true, false],
            '2027-04-09 15:00:00' => [true, false],
            '2027-04-10 04:00:00' => [true, false],
            '2027-04-10 06:00:00' => [true, true],
        ] as $cuando => $esperado) {
            $this->travelTo($cuando);
            $this->assertSame($esperado, [$fin->vencida(), $fin->soloLectura()], $cuando);
        }
        $this->assertSame('09/04/2027', $fin->finDeGracia()->format('d/m/Y'));
    }

    public function test_en_el_plazo_de_gracia_todo_funciona_y_solo_avisa_al_admin(): void
    {
        $this->vence('2027-03-01');

        $this->actingAs($this->jefe)->post("/operativo/zona/{$this->zona->id}/paisaje", ['accion_estado' => 'borrador'])->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertSame(1, EvaluacionPaisaje::count());
        $this->get('/mis-zonas')->assertDontSee('venció');
        $this->actingAs($this->admin)->get('/admin/zonas')->assertSee('hasta el 31/03/2027');
    }

    public function test_despues_solo_se_puede_ver_y_descargar(): void
    {
        $this->paisajeCon($this->zona, 3.0);
        $antes = EvaluacionPaisaje::sole()->getAttributes();
        $this->vence('2027-01-31');
        $panel = "/operativo/zona/{$this->zona->id}";

        $this->actingAs($this->jefe);
        foreach ([$panel, "{$panel}/paisaje/resultados", "{$panel}/ficha.pdf", "{$panel}/resultados.xlsx", "{$panel}/inventarios", '/mis-zonas'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get("{$panel}/evaluacion-fit")->assertOk()->assertSee('solo se puede ver y descargar')->assertDontSee('Guardar borrador');

        foreach ([['post', "{$panel}/paisaje"], ['post', "{$panel}/evaluacion-potencialidad/reconfigurar"], ['post', "{$panel}/involucrados"], ['post', "{$panel}/tareas"], ['post', "/mi-equipo/{$this->zona->id}/invitaciones"]] as [$metodo, $url]) {
            $this->{$metodo}($url, ['accion_estado' => 'borrador', 'nombre' => 'X', 'email' => 'x@ejemplo.test'])->assertRedirect()->assertSessionHas('error');
        }
        $this->get("{$panel}/inventarios/create")->assertRedirect('/dashboard');
        $this->assertSame($antes, EvaluacionPaisaje::sole()->getAttributes());
        $this->assertSame([0, 0], [Invitacion::count(), $this->zona->involucrados()->count()]);

        $this->actingAs($this->admin)->post('/admin/zonas', ['nombre' => 'Otra', 'lugar_id' => $this->zona->lugar_id])->assertSessionHas('error');
        $this->delete("/admin/zonas/{$this->zona->id}");
        $this->assertSame(1, Zona::count());

        // Lo suyo, sí; y al renovar vuelve todo.
        $this->patch('/profile/avisos', ['correo' => []])->assertSessionHas('success');
        $this->actingAs($this->super)->put("/plataforma/clientes/{$this->cliente->id}/licencia", $this->datos(['herramientas' => ['paisaje']]))->assertSessionHasNoErrors();
        $this->actingAs($this->jefe->fresh())->post("{$panel}/paisaje", ['accion_estado' => 'borrador'])->assertSessionMissing('error');
    }

    // ── Avisar ───────────────────────────────────────────────────────────────

    public function test_avisa_una_vez_en_cada_plazo(): void
    {
        $this->licencia(['fin' => '2027-05-10']);
        $this->licencia(['fin' => '2027-05-10'], $suspendido = $this->cliente('Suspendido'));
        $suspendido->activa = false;
        $suspendido->save();

        // 61 días, 60, 31, 30, 8, 7, el último, vencida, el último de gracia y solo lectura.
        $dias = ['2027-03-10' => 0, '2027-03-11' => 1, '2027-04-09' => 1, '2027-04-10' => 2, '2027-05-02' => 2, '2027-05-03' => 3,
            '2027-05-10' => 3, '2027-05-11' => 4, '2027-06-09' => 4, '2027-06-10' => 5, '2027-09-01' => 5];

        foreach ($dias as $dia => $cuantos) {
            $this->travelTo("{$dia} 15:00:00");
            Licencias::avisar();
            Licencias::avisar();
            foreach ([$this->admin, $this->super] as $persona) {
                $this->assertSame($cuantos, $persona->avisos()->count(), "{$dia}, rol {$persona->role_id}");
            }
        }
        $this->assertSame(0, $this->jefe->avisos()->count());
        $this->assertSame('Licencia de GAD de Gualaceo: vence el 10/05/2027, en 60 días.', $this->super->avisos()->orderBy('id')->value('texto'));
    }

    public function test_el_aviso_sale_al_abrir_el_inicio_tambien_a_quien_lo_abre(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $this->vence('2027-03-17');
        $this->admin->forceFill(['sin_correo' => ['licencia']])->save();

        // Lo dispara cualquiera, aunque sea de otro cliente.
        $ajeno = $this->persona(User::ROL_JEFE, $this->cliente('Otro'));
        $this->actingAs($ajeno)->get('/mis-zonas')->assertOk();
        $this->assertSame([1, 1, 0], [$this->admin->avisos()->count(), $this->super->avisos()->count(), $ajeno->avisos()->count()]);
        Mail::assertSent(Mensaje::class, 1);
        Mail::assertSent(Mensaje::class, fn ($m) => $m->hasTo($this->super->email));

        // El mismo día no se vuelve a mirar.
        Aviso::query()->delete();
        Licencia::query()->update(['avisada' => null]);
        $this->travel(5)->hours();
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();
        $this->assertSame(0, Aviso::count());
        $this->travel(1)->days();
        $this->get('/admin/dashboard')->assertOk();
        $this->assertSame(1, $this->admin->avisos()->count());
        $this->get('/avisos/' . $this->admin->avisos()->value('id'))->assertRedirect('/admin/organizacion');
        $this->get('/admin/organizacion')->assertSee('en 6 días');
    }

    public function test_renovar_empieza_otra_cuenta_y_no_avisa_de_lo_recien_puesto(): void
    {
        $this->vence('2027-03-01');
        Licencias::avisar();
        $url = "/plataforma/clientes/{$this->cliente->id}/licencia";

        // Una prueba de 14 días ya nace dentro de los 30.
        $this->actingAs($this->super)->put($url, $this->datos(['fin' => '2027-03-24']))->assertSessionHasNoErrors();
        Aviso::query()->delete();
        Licencias::avisar();
        $this->assertSame(0, Aviso::count());

        $this->travelTo('2027-03-17 15:00:00');
        Licencias::avisar();
        $this->assertSame(1, $this->admin->avisos()->count());

        // Cambiar otra cosa no se come el aviso que toca hoy.
        $this->travelTo('2027-03-25 15:00:00');
        $this->put($url, $this->datos(['fin' => '2027-03-24', 'max_zonas' => 8]));
        Licencias::avisar();
        $this->assertSame(2, $this->admin->avisos()->count());

        // Ni lo repite.
        $this->put($url, $this->datos(['fin' => '2027-03-24', 'max_zonas' => 9]));
        Licencias::avisar();
        $this->assertSame(2, $this->admin->avisos()->count());
    }

    public function test_nuestro_inicio_dice_a_quien_hay_que_renovar(): void
    {
        $this->vence('2027-03-20');
        $lejos = $this->cliente('Lejos');
        $this->licencia([], $lejos);
        $this->cliente('Sin nada');

        $this->assertSame(['GAD de Gualaceo', 'Sin nada'], $this->actingAs($this->super)->get('/plataforma')->assertOk()->viewData('renovar')->pluck('nombre')->all());
        $this->get('/plataforma')->assertSee('Vence el 20/03/2027, en 10 días.');
    }

    public function test_cada_ruta_de_la_zona_sabe_de_que_matriz_es(): void
    {
        // Una ruta nueva sin matriz reconocida quedaría abierta a todos.
        $generales = ['operativo.zona.panel', 'operativo.zona.ficha', 'operativo.zona.excel', 'operativo.tareas.index', 'operativo.tareas.store',
            'operativo.validacion.pedir', 'operativo.validacion.retirar', 'operativo.validacion.validar', 'operativo.validacion.devolver'];

        foreach (Route::getRoutes() as $ruta) {
            if (str_starts_with($ruta->uri(), 'operativo/zona/{zona}') && ! in_array($ruta->getName(), $generales, true)) {
                $ruta->parameters = [];
                $this->assertNotNull(Licenciada::clave($ruta), $ruta->getName());
            }
        }
    }
}
