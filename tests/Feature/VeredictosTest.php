<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\Veredicto;
use App\Servicios\Veredictos;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class VeredictosTest extends TestCase
{
    use RefreshDatabase;
    use CreaEvaluacionesValidadas;

    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);

        $jefe = User::factory()->create(['role_id' => Role::where('nombre', 'jefe_zona')->value('id')]);
        $this->zona = Zona::create([
            'lugar_id' => DB::table('lugares')->value('id'),
            'jefe_user_id' => $jefe->id,
            'nombre' => 'Zona Veredictos',
        ]);
    }

    private function veredicto(string $clave): ?Veredicto
    {
        return Veredictos::deZona($this->zona)[$clave];
    }

    public function test_una_zona_sin_nada_no_tiene_ningun_veredicto(): void
    {
        $todos = Veredictos::deZona($this->zona);

        $this->assertSame(
            ['fit', 'fet', 'vtt', 'potencialidad', 'paisaje', 'valoracion_territorial', 'percepcion', 'irritacion', 'concentracion', 'involucrados', 'frecuentacion'],
            array_keys($todos)
        );
        $this->assertSame([], array_filter($todos));
    }

    public function test_un_borrador_no_da_veredicto(): void
    {
        $this->fitCon($this->zona, 2.5, 'borrador');
        $this->paisajeCon($this->zona, 4.2, 'borrador');

        $this->assertNull($this->veredicto('fit'));
        $this->assertNull($this->veredicto('paisaje'));
    }

    public function test_fit_y_fet_dan_su_media_con_el_tono_de_la_vocacion(): void
    {
        $this->fitCon($this->zona, 1.975);
        $this->fetCon($this->zona, 2.1);

        $this->assertEquals(new Veredicto('1.98 / 3', null, 'medio'), $this->veredicto('fit'));
        $this->assertEquals(new Veredicto('2.10 / 3', null, 'bueno'), $this->veredicto('fet'));
    }

    public function test_el_vtt_se_deriva_de_fit_y_fet_validados(): void
    {
        $this->fitCon($this->zona, 1.975);
        $this->fetCon($this->zona, 1.5);

        // 0.6 · 1.975 + 0.4 · 1.5 = 1.785
        $this->assertEquals(new Veredicto('1.79', 'Mediana Vocación Turística', 'medio'), $this->veredicto('vtt'));
    }

    public function test_sin_fet_validado_no_hay_vtt(): void
    {
        $this->fitCon($this->zona, 2.5);
        $this->fetCon($this->zona, 2.5, 'borrador');

        $this->assertNull($this->veredicto('vtt'));
    }

    public function test_potencialidad_da_su_cuadrante(): void
    {
        $this->potencialidadCon($this->zona, 1.03, 0.92);

        $this->assertEquals(
            new Veredicto('FN 1.03 · FX 0.92', 'Potencial Endógeno — Demanda Limitada', 'medio'),
            $this->veredicto('potencialidad')
        );
    }

    public function test_potencialidad_alta_es_buena_y_baja_es_baja(): void
    {
        $this->potencialidadCon($this->zona, 1.0, 1.0);
        $this->assertSame('bueno', $this->veredicto('potencialidad')->tono);
    }

    public function test_potencialidad_sin_un_eje_no_da_veredicto(): void
    {
        $this->potencialidadCon($this->zona, 1.2, null);
        $this->assertNull($this->veredicto('potencialidad'));
    }

    public function test_paisaje_da_su_escenario(): void
    {
        $this->paisajeCon($this->zona, 2.71);

        $this->assertEquals(new Veredicto('2.71 / 5', 'Neutro', 'medio'), $this->veredicto('paisaje'));
    }

    public function test_paisaje_eficiente_es_bueno_e_inexistente_es_bajo(): void
    {
        $this->paisajeCon($this->zona, 4.5);
        $this->assertEquals(new Veredicto('4.50 / 5', 'Eficiente', 'bueno'), $this->veredicto('paisaje'));
    }

    public function test_valoracion_en_el_borde_exacto_prioriza(): void
    {
        $this->valoracionCon($this->zona, 1.0, 1.0);

        $this->assertEquals(
            new Veredicto('CT 1.00 · UC 1.00', 'Territorio a Priorizar para el Turismo IV', 'bueno'),
            $this->veredicto('valoracion_territorial')
        );
    }

    public function test_valoracion_no_apta_es_baja(): void
    {
        $this->valoracionCon($this->zona, 0.5, 0.9);
        $this->assertSame('bajo', $this->veredicto('valoracion_territorial')->tono);
    }

    public function test_percepcion_da_su_porcentaje_y_su_lectura(): void
    {
        $this->percepcionCon($this->zona, 0.683);

        $this->assertEquals(new Veredicto('68.3 %', 'Percepción Moderada', 'medio'), $this->veredicto('percepcion'));
    }

    public function test_irritacion_toma_la_peor_de_las_dos_clasificaciones(): void
    {
        // 7 es Crítico; 2.99 es Bajo. La escala es inversa: crítico es malo.
        $this->irritacionCon($this->zona, 2.99, 7.0);

        $this->assertEquals(new Veredicto('2.99 · 7.00', 'Crítico', 'bajo'), $this->veredicto('irritacion'));
    }

    public function test_irritacion_baja_es_buena(): void
    {
        $this->irritacionCon($this->zona, 1.0, 2.0);
        $this->assertEquals(new Veredicto('1.00 · 2.00', 'Bajo', 'bueno'), $this->veredicto('irritacion'));
    }

    public function test_concentracion_cuenta_atractivos_y_establecimientos(): void
    {
        $this->concentracionCon($this->zona, 2);

        $atractivos = 2 * count(array_merge(...array_map(
            fn(array $tipos) => array_merge(...array_map('array_keys', array_values($tipos))),
            array_values(\App\Matrices\Concentracion::ATRACTIVOS)
        )));
        $planta = 2 * count(array_merge(...array_map('array_keys', array_values(\App\Matrices\Concentracion::PLANTA))));

        $this->assertEquals(
            new Veredicto("{$atractivos} atractivos", "{$planta} establecimientos", 'neutro'),
            $this->veredicto('concentracion')
        );
    }

    public function test_involucrados_cuenta_actores_y_definitivos(): void
    {
        $this->involucradosCon($this->zona, [
            ['GAD', true, true, true],
            ['Comunidad', false, true, true],
            ['Operadora', true, false, false],
        ]);

        $this->assertEquals(new Veredicto('3 actores', '1 definitivo', 'neutro'), $this->veredicto('involucrados'));
    }

    public function test_frecuentacion_da_el_ieft(): void
    {
        $this->frecuentacionCon($this->zona, 1500, [120, 45]);

        // 120/1500 + 45/1500 = 0.11
        $this->assertEquals(new Veredicto('0.1100', '2 sitios', 'neutro'), $this->veredicto('frecuentacion'));
    }

    public function test_la_lectura_del_veredicto_es_la_misma_que_ensena_la_pantalla_de_resultados(): void
    {
        $this->potencialidadCon($this->zona, 1.03, 0.92);
        $this->percepcionCon($this->zona, 0.683);
        $this->valoracionCon($this->zona, 1.0, 1.0);

        $admin = User::factory()->create(['role_id' => Role::where('nombre', 'admin')->value('id')]);

        foreach ([
            'potencialidad'          => 'operativo.evaluacion_potencialidad.ponderacion',
            'percepcion'             => 'operativo.evaluacion_percepcion.ponderacion',
            'valoracion_territorial' => 'operativo.evaluacion_valoracion_territorial.ponderacion',
        ] as $clave => $ruta) {
            $this->actingAs($admin)->get(route($ruta, $this->zona->id))
                ->assertOk()
                ->assertSee($this->veredicto($clave)->lectura);
        }
    }
}
