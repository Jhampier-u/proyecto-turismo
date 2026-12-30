<?php

namespace Tests\Feature;

use App\Matrices\Producto\Catalogo;
use App\Models\EvaluacionFit;
use App\Models\EvaluacionPercepcion;
use App\Models\EvaluacionPotencialidad;
use App\Models\EvaluacionProducto;
use App\Models\FrecuentacionConfig;
use App\Models\Inventario;
use App\Models\Involucrado;
use App\Models\PotencialidadCamposActivos;
use App\Models\SitioFrecuentacion;
use App\Models\User;
use App\Models\Zona;
use App\Matrices\Fit;
use App\Matrices\Involucrados;
use App\Servicios\SinPisar;
use Illuminate\Http\Request;
use App\Matrices\Potencialidad;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

/** Dos personas con el mismo formulario abierto. */
class SinPisarTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private User $jefe;
    private User $eva;
    private User $luis;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $cliente    = $this->cliente('GAD de Gualaceo');
        $this->jefe = $this->persona(User::ROL_JEFE, $cliente, ['name' => 'Ana Jefa']);
        $this->eva  = $this->persona(User::ROL_EQUIPO, $cliente, ['name' => 'Eva Campo']);
        $this->luis = $this->persona(User::ROL_EQUIPO, $cliente, ['name' => 'Luis Campo']);
        $this->zona = $this->zonaDe($cliente, $this->jefe, 'El Cajas');
        $this->zona->equipo()->attach([$this->eva->id, $this->luis->id]);
    }

    private function url(string $resto): string
    {
        return "/operativo/zona/{$this->zona->id}/{$resto}";
    }

    /** Lo que el formulario enviaría de verdad: se lee de la página. */
    private function abrir(User $quien, string $resto): array
    {
        $html = $this->actingAs($quien)->get($this->url($resto))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/name="partida" value="([^"]*)"/', $html, $m), "{$resto} no lleva la partida");

        return ['partida' => html_entity_decode($m[1], ENT_QUOTES)];
    }

    private function guardar(User $quien, string $resto, array $datos, string $metodo = 'post'): TestResponse
    {
        return $this->actingAs($quien)->from($this->url($resto))->{$metodo}($this->url($resto), $datos);
    }

    public function test_cada_quien_responde_lo_suyo_y_no_se_pierde_nada(): void
    {
        $eva  = $this->abrir($this->eva, 'evaluacion-fit');
        $luis = $this->abrir($this->luis, 'evaluacion-fit');

        $this->guardar($this->eva, 'evaluacion-fit', $eva + ['recursos_culturales' => '2', 'recursos_naturales' => '3']);
        $this->guardar($this->luis, 'evaluacion-fit', $luis + ['atractivos_sitios' => '0'])
            ->assertSessionHas('success', 'Borrador guardado. Llevas 3 de 18 criterios. Eva Campo también guardó cambios mientras tanto: se conservan.');

        $fit = EvaluacionFit::sole();
        $this->assertSame([2, 3, 0], [$fit->recursos_culturales, $fit->recursos_naturales, $fit->atractivos_sitios]);
    }

    public function test_si_chocan_se_pregunta_y_la_segunda_vez_se_guarda(): void
    {
        $eva  = $this->abrir($this->eva, 'evaluacion-fit');
        $luis = $this->abrir($this->luis, 'evaluacion-fit');

        $this->guardar($this->eva, 'evaluacion-fit', $eva + ['recursos_culturales' => '2', 'recursos_naturales' => '3']);
        $this->guardar($this->luis, 'evaluacion-fit', $luis + ['recursos_culturales' => '0', 'atractivos_sitios' => '1'])
            ->assertRedirect($this->url('evaluacion-fit'));
        $this->assertSame([2, null], [EvaluacionFit::sole()->recursos_culturales, EvaluacionFit::sole()->atractivos_sitios]);

        $html = $this->get($this->url('evaluacion-fit'))
            ->assertSee('Eva Campo guardó cambios mientras lo tenías abierto. Todavía no se ha guardado lo tuyo.')
            ->assertSee('Se añadió 1 respuesta suya')
            ->assertSee(Fit::todos()['recursos_culturales']['nombre'] . ': puso «2»')
            ->assertSee('avisoCambios(true)', false)
            ->getContent();
        preg_match('/name="partida" value="([^"]*)"/', $html, $m);
        $segunda = ['partida' => html_entity_decode($m[1], ENT_QUOTES)];
        $this->assertSame(2, json_decode($segunda['partida'], true)['recursos_culturales']);

        $this->guardar($this->luis, 'evaluacion-fit', $segunda + ['recursos_culturales' => '0', 'recursos_naturales' => '3', 'atractivos_sitios' => '1'])
            ->assertSessionMissing('pisado');
        $fit = EvaluacionFit::sole();
        $this->assertSame([0, 3, 1], [$fit->recursos_culturales, $fit->recursos_naturales, $fit->atractivos_sitios]);
    }

    public function test_borrar_una_respuesta_propia_la_borra(): void
    {
        $this->guardar($this->eva, 'evaluacion-fit', ['recursos_culturales' => '2', 'recursos_naturales' => '3']);
        $this->guardar($this->eva, 'evaluacion-fit', $this->abrir($this->eva, 'evaluacion-fit') + ['recursos_naturales' => '3'])->assertSessionMissing('pisado');

        $this->assertNull(EvaluacionFit::sole()->recursos_culturales);
    }

    public function test_si_la_validacion_falla_lo_sumado_no_se_pierde(): void
    {
        $eva  = $this->abrir($this->eva, 'evaluacion-fit');
        $luis = $this->abrir($this->luis, 'evaluacion-fit');
        $this->guardar($this->eva, 'evaluacion-fit', $eva + ['recursos_naturales' => '3']);

        $this->guardar($this->luis, 'evaluacion-fit', $luis + ['recursos_culturales' => '9'])->assertSessionHasErrors('recursos_culturales');

        $this->assertEquals(3, session()->getOldInput('recursos_naturales'));
    }

    public function test_no_se_valida_lo_que_no_se_ha_visto(): void
    {
        $todo = array_fill_keys(array_keys(Fit::todos()), '1');
        $this->guardar($this->eva, 'evaluacion-fit', $todo);
        $ana = $this->abrir($this->jefe, 'evaluacion-fit');
        $this->guardar($this->eva, 'evaluacion-fit', ['recursos_culturales' => '3'] + $todo);

        $this->guardar($this->jefe, 'evaluacion-fit', $ana + $todo + ['accion_estado' => 'confirmado'])->assertSessionHas('pisado');
        $this->assertSame(['borrador', 3], [EvaluacionFit::sole()->estado, EvaluacionFit::sole()->recursos_culturales]);
        $this->get($this->url('evaluacion-fit'))->assertSee('Revísalas y vuelve a validar.');

        $this->guardar($this->jefe, 'evaluacion-fit', $this->abrir($this->jefe, 'evaluacion-fit') + ['recursos_culturales' => '3', 'accion_estado' => 'confirmado'] + $todo);
        $this->assertSame('confirmado', EvaluacionFit::sole()->estado);
    }

    public function test_todos_los_formularios_llevan_la_partida(): void
    {
        foreach (['evaluacion-fit', 'evaluacion-fet', 'evaluacion-potencialidad', 'paisaje', 'valoracion-territorial', 'evaluacion-percepcion', 'irritacion', 'concentracion', 'frecuentacion'] as $resto) {
            $this->abrir($this->luis, $resto);
        }
        foreach (array_filter(Catalogo::ENTRADAS, fn ($e) => $e['varias'] === null) as $clave => $_) {
            $this->abrir($this->luis, "producto/{$clave}");
        }
    }

    public function test_percepcion_junta_tambien_el_texto_y_no_confunde_los_saltos_de_linea(): void
    {
        $this->guardar($this->eva, 'evaluacion-percepcion', ['acciones_mejora' => "Uno\nDos"]);
        $eva  = $this->abrir($this->eva, 'evaluacion-percepcion');
        $luis = $this->abrir($this->luis, 'evaluacion-percepcion');

        $this->guardar($this->eva, 'evaluacion-percepcion', $eva + ['acciones_mejora' => "Uno\r\nDos\r\nTres"]);
        $this->guardar($this->luis, 'evaluacion-percepcion', $luis + ['acciones_mejora' => "Uno\r\nDos", 'ds1_posicion_turistica' => '2'])->assertSessionMissing('pisado');

        $this->assertStringContainsString('Tres', EvaluacionPercepcion::sole()->acciones_mejora);
        $this->assertEquals(2, EvaluacionPercepcion::sole()->ds1_posicion_turistica);
    }

    public function test_potencialidad_no_pregunta_por_los_campos_apagados(): void
    {
        [$apagado, $activo, $otro] = array_slice(array_keys(array_merge(...array_values(Potencialidad::SECCIONES))), 0, 3);
        EvaluacionPotencialidad::create(['zona_id' => $this->zona->id, 'user_id' => $this->eva->id, 'estado' => 'borrador', $apagado => 1]);
        PotencialidadCamposActivos::create(['zona_id' => $this->zona->id, 'campos_activos' => [$activo, $otro]]);
        $luis = $this->abrir($this->luis, 'evaluacion-potencialidad');
        EvaluacionPotencialidad::sole()->update([$apagado => 2, $otro => 2]);

        $this->guardar($this->luis, 'evaluacion-potencialidad', $luis + [$activo => '1'])->assertSessionMissing('pisado');

        $this->assertEquals([2, 1, 2], array_values(EvaluacionPotencialidad::sole()->only([$apagado, $activo, $otro])));
    }

    public function test_producto_junta_campo_a_campo_y_las_tablas_enteras(): void
    {
        foreach (Catalogo::ENTRADAS as $clave => $entrada) {
            $completas = Catalogo::instrumento($clave)->limpiar(ProductoTest::completas($clave));
            $ruta      = "producto/{$clave}";
            if ($entrada['varias'] !== null) {
                $fila = EvaluacionProducto::create(['zona_id' => $this->zona->id, 'user_id' => $this->eva->id, 'matriz' => $clave, 'nombre' => 'Uno']);
                $ruta .= "/{$fila->id}";
            }
            $nombre = $entrada['varias'] !== null ? ['nombre' => 'Uno'] : [];
            $eva    = $this->abrir($this->eva, $ruta);
            $luis   = $this->abrir($this->luis, $ruta);

            $this->guardar($this->eva, $ruta, $eva + $nombre + $completas)->assertSessionHasNoErrors();
            $this->guardar($this->luis, $ruta, $luis + $nombre + ['observaciones' => 'De Luis'])->assertSessionMissing('pisado');

            $fila = EvaluacionProducto::where('matriz', $clave)->sole();
            $this->assertEquals($completas, $fila->respuestas, $clave);
            $this->assertSame('De Luis', $fila->observaciones, $clave);

            // Volver a guardar lo que se ve no es un choque.
            $this->guardar($this->luis, $ruta, $this->abrir($this->luis, $ruta) + $nombre + ['observaciones' => 'De Luis'] + $completas)
                ->assertSessionMissing('pisado');
            $this->assertEquals($completas, EvaluacionProducto::where('matriz', $clave)->sole()->respuestas, $clave);
        }
    }

    public function test_un_actor_no_pisa_otro_cambio(): void
    {
        $campos = Involucrados::campos();
        $actor  = Involucrado::create(['zona_id' => $this->zona->id, 'nombre' => 'Junta', $campos[0] => 1, 'tiene_poder' => true]);
        $luis   = $this->abrir($this->luis, "involucrados/{$actor->id}/editar");
        $actor->update([$campos[1] => 2, 'tiene_poder' => false, 'tiene_urgencia' => true]);

        $put = fn (array $datos) => $this->actingAs($this->luis)->from('/x')->put($this->url("involucrados/{$actor->id}"), $datos);
        $put($luis + ['nombre' => 'Junta', $campos[0] => '3', 'tiene_poder' => '1'])->assertSessionMissing('pisado');
        $actor->refresh();
        $this->assertSame([3, 2, false, true], [$actor->{$campos[0]}, $actor->{$campos[1]}, $actor->tiene_poder, $actor->tiene_urgencia]);

        $put($luis + ['nombre' => 'Junta parroquial', $campos[0] => '2', 'tiene_poder' => '1'])->assertSessionHas('pisado');
        $this->assertSame('Junta', $actor->fresh()->nombre);
    }

    public function test_sitio_superficie_e_inventario_tampoco(): void
    {
        $sitio = SitioFrecuentacion::create(['zona_id' => $this->zona->id, 'nombre' => 'Laguna', 'det' => 10]);
        $luis  = $this->abrir($this->luis, "frecuentacion/{$sitio->id}/editar");
        $sitio->update(['det' => 25]);
        $this->put($this->url("frecuentacion/{$sitio->id}"), $luis + ['nombre' => 'Laguna Grande', 'det' => '10'])->assertSessionMissing('pisado');
        $this->assertSame(['Laguna Grande', 25.0], [$sitio->fresh()->nombre, (float) $sitio->fresh()->det]);

        $luis = $this->abrir($this->luis, 'frecuentacion');
        FrecuentacionConfig::create(['zona_id' => $this->zona->id, 'user_id' => $this->eva->id, 'st' => 120.5]);
        $this->post($this->url('frecuentacion/superficie'), $luis + ['st' => '90'])->assertSessionHas('pisado');
        $this->assertSame(120.5, FrecuentacionConfig::sole()->st);

        $recurso = Inventario::create([
            'zona_id' => $this->zona->id, 'categoria_id' => DB::table('categorias_recurso')->whereNotNull('parent_id')->value('id'),
            'propietario_id' => DB::table('tipos_propietario')->value('id'), 'creado_por_user_id' => $this->eva->id,
            'nombre_recurso' => 'Laguna', 'descripcion' => 'Corta', 'estado_conservacion' => 'Bueno',
        ]);
        $luis   = $this->abrir($this->luis, "inventarios/{$recurso->id}/edit");
        $viejos = $recurso->only(['categoria_id', 'propietario_id', 'nombre_recurso', 'descripcion', 'estado_conservacion']);
        $recurso->update(['descripcion' => 'Larga y buena']);
        $this->put($this->url("inventarios/{$recurso->id}"), $luis + ['estado_conservacion' => 'Malo'] + $viejos)->assertSessionMissing('pisado');
        $this->assertSame(['Larga y buena', 'Malo'], [$recurso->fresh()->descripcion, $recurso->fresh()->estado_conservacion]);
    }

    public function test_una_partida_rota_no_tumba_el_guardado(): void
    {
        foreach (['', 'no es json', '3', ['a'], '[]', '{"recursos_culturales":{"a":[1]}}'] as $partida) {
            $this->guardar($this->luis, 'evaluacion-fit', ['partida' => $partida, 'recursos_culturales' => '2'])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertSame(2, EvaluacionFit::sole()->recursos_culturales);
    }

    private function juntar(array $partida, array $guardado, array $enviado): array
    {
        $request = Request::create('/', 'POST', ['partida' => json_encode($partida)] + $enviado);
        $juntas  = SinPisar::juntar($request, $guardado, $enviado);

        return [$request->except('partida'), $juntas->aviso('') !== '', $juntas->pregunta($request, []) !== null];
    }

    public function test_reglas_de_la_fusion(): void
    {
        $this->actingAs($this->luis);

        // [partida, guardado, enviado] => [queda, ¿sumó?, ¿pregunta?]
        foreach ([
            'las dos ponen lo mismo'   => [['a' => null], ['a' => 2], ['a' => '2'], ['a' => '2'], false, false],
            'el mismo número'          => [['a' => 1], ['a' => 120.5], ['a' => '120.50'], ['a' => '120.50'], false, false],
            'sin marcar es vacío'      => [['a' => false], ['a' => false], [], ['a' => null], false, false],
            'la otra la borró'         => [['a' => 2], ['a' => null], ['a' => '2'], ['a' => null], true, false],
            'dentro de un grupo'       => [['g' => ['x' => 1, 'y' => 1]], ['g' => ['x' => 2, 'y' => 1]], ['g' => ['x' => '1', 'y' => '3']], ['g' => ['x' => 2, 'y' => '3']], true, false],
            'filas: la tabla entera'   => [['t' => [['n' => 'A']]], ['t' => [['n' => 'A'], ['n' => 'B']]], ['t' => [['n' => 'C']]], ['t' => [['n' => 'C']]], false, true],
            'filas que no se tocaron'  => [['t' => [['n' => 'A']]], ['t' => [['n' => 'A'], ['n' => 'B']]], ['t' => [['n' => 'A']]], ['t' => [['n' => 'A'], ['n' => 'B']]], true, false],
        ] as $caso => [$partida, $guardado, $enviado, $queda, $sumo, $pregunta]) {
            $this->assertSame([$queda, $sumo, $pregunta], $this->juntar($partida, $guardado, $enviado), $caso);
        }
    }
}
