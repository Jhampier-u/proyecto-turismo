<?php

namespace Tests\Feature;

use App\Matrices\Registro;
use App\Models\Role;
use App\Models\SitioFrecuentacion;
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

    /** Otra zona con el mismo jefe, para probar un segundo caso en el mismo test. */
    private function otraZona(string $nombre = 'Otra zona'): Zona
    {
        return Zona::create([
            'lugar_id'     => $this->zona->lugar_id,
            'jefe_user_id' => $this->zona->jefe_user_id,
            'nombre'       => $nombre,
        ]);
    }

    /** Cuenta los campos de Concentración de un grupo de tablas, sin fijar el número. */
    private function contarCampos(array $grupos): int
    {
        $total = 0;
        foreach ($grupos as $grupo) {
            foreach ($grupo as $campos) {
                $total += count($campos);
            }
        }

        return $total;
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

        $otra = $this->otraZona();
        $this->potencialidadCon($otra, 0.5, 0.5);
        $bajo = Veredictos::deZona($otra)['potencialidad'];
        $this->assertSame('Bajo Potencial Turístico', $bajo->lectura);
        $this->assertSame('bajo', $bajo->tono);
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

        $otra = $this->otraZona();
        $this->paisajeCon($otra, 0.8);
        $this->assertEquals(new Veredicto('0.80 / 5', 'Inexistente', 'bajo'), Veredictos::deZona($otra)['paisaje']);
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

        $atractivos = 2 * $this->contarCampos(\App\Matrices\Concentracion::ATRACTIVOS);
        $planta     = 2 * $this->contarCampos([\App\Matrices\Concentracion::PLANTA]);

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

    public function test_un_solo_actor_va_en_singular(): void
    {
        $this->involucradosCon($this->zona, [['GAD', false, true, false]]);

        $this->assertEquals(new Veredicto('1 actor', '0 definitivos', 'neutro'), $this->veredicto('involucrados'));
    }

    public function test_un_mapa_de_validadas_ya_cargado_da_lo_mismo(): void
    {
        $this->fitCon($this->zona, 1.975);
        $this->fetCon($this->zona, 1.5);
        $this->paisajeCon($this->zona, 2.71);
        $this->percepcionCon($this->zona, 0.72, 'borrador');
        $this->involucradosCon($this->zona, [['GAD', true, true, true]]);
        $this->frecuentacionCon($this->zona, 1500, [120, 45]);

        $validadas = Veredictos::validadas($this->zona);

        $this->assertNull($validadas['percepcion']);
        $this->assertSame('confirmado', $validadas['fit']->estado);
        $this->assertEquals(Veredictos::deZona($this->zona), Veredictos::deZona($this->zona, $validadas));
        // Con los actores y sitios ya cargados en la zona, también.
        $this->assertEquals(
            Veredictos::deZona($this->zona),
            Veredictos::deZona($this->zona->fresh()->load('involucrados', 'frecuentacionSitios'), $validadas)
        );
    }

    public function test_frecuentacion_da_el_ieft(): void
    {
        $this->frecuentacionCon($this->zona, 1500, [120, 45]);

        // 120/1500 + 45/1500 = 0.11
        $this->assertEquals(new Veredicto('0.1100', '2 sitios', 'neutro'), $this->veredicto('frecuentacion'));
    }

    public function test_vtt_en_los_bordes_de_cada_vocacion(): void
    {
        foreach ([
            [2.1, 'Alta Vocación Turística', 'bueno', '2.10'],
            [1.1, 'Mediana Vocación Turística', 'medio', '1.10'],
            [0.5, 'Baja Vocación Turística', 'bajo', '0.50'],
        ] as [$valor, $lectura, $tono, $cifra]) {
            $zona = $this->otraZona();
            $this->fitCon($zona, $valor);
            $this->fetCon($zona, $valor);

            $this->assertEquals(new Veredicto($cifra, $lectura, $tono), Veredictos::deZona($zona)['vtt']);
        }
    }

    public function test_percepcion_favorable_y_desfavorable(): void
    {
        $this->percepcionCon($this->zona, 0.70);
        $this->assertEquals(new Veredicto('70.0 %', 'Percepción Favorable', 'bueno'), $this->veredicto('percepcion'));

        $otra = $this->otraZona();
        $this->percepcionCon($otra, 0.39);
        $this->assertEquals(new Veredicto('39.0 %', 'Percepción Desfavorable', 'bajo'), Veredictos::deZona($otra)['percepcion']);
    }

    public function test_involucrados_y_concentracion_en_borrador_no_dan_veredicto(): void
    {
        $this->involucradosCon($this->zona, [['GAD', true, true, true]], 'borrador');
        $this->concentracionCon($this->zona, 2, 'borrador');

        $this->assertNull($this->veredicto('involucrados'));
        $this->assertNull($this->veredicto('concentracion'));
    }

    public function test_frecuentacion_con_un_sitio_sin_det_no_da_veredicto(): void
    {
        $this->frecuentacionCon($this->zona, 1500, [120]);
        SitioFrecuentacion::create(['zona_id' => $this->zona->id, 'nombre' => 'Sin DET', 'orden' => 2]);

        $this->assertNull($this->veredicto('frecuentacion'));
    }

    public function test_frecuentacion_con_superficie_cero_no_da_veredicto(): void
    {
        $this->frecuentacionCon($this->zona, 0, [120]);

        $this->assertNull($this->veredicto('frecuentacion'));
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
                ->assertSee('>' . $this->veredicto($clave)->lectura . '</p>', false);
        }
    }

    /** Las consultas que hace $accion. */
    private function consultas(callable $accion): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $accion();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    }

    public function test_de_zona_hace_una_consulta_por_matriz_y_una_por_lista_validada(): void
    {
        $matrices = count(Registro::matrices());
        $this->assertSame($matrices, $this->consultas(fn() => Veredictos::deZona($this->zona)));

        $this->involucradosCon($this->zona, [['Ana', true, true, true]]);
        $this->frecuentacionCon($this->zona, 1500, [120]);
        $this->assertSame($matrices + 2, $this->consultas(fn() => Veredictos::deZona($this->zona)));
    }

    public function test_de_zonas_da_lo_mismo_que_de_zona_una_a_una(): void
    {
        $llena = $this->zona;
        $this->fitCon($llena, 2.5);
        $this->fetCon($llena, 2.0);
        $this->involucradosCon($llena, [['Ana', true, true, true], ['Luis', true, false, false]]);
        $this->frecuentacionCon($llena, 1500, [120, 45]);

        $borrador = $this->otraZona('Con borrador');
        $this->fitCon($borrador, 2.5, 'borrador');
        $this->fetCon($borrador, 2.0);
        $this->involucradosCon($borrador, [['Eva', true, true, true]]);

        $vacia = $this->otraZona('Vacía');

        $claves = array_keys(Veredictos::deZona($llena));
        $juntas = Veredictos::deZonas(Zona::all(), $claves);

        foreach ([$llena, $borrador, $vacia] as $zona) {
            $this->assertEquals(Veredictos::deZona($zona), $juntas[$zona->id], $zona->nombre);
        }

        $this->assertNotNull($juntas[$llena->id]['vtt']);
        $this->assertNull($juntas[$borrador->id]['vtt'], 'Con el FIT en borrador no hay VTT.');
        $this->assertSame('2 actores', $juntas[$llena->id]['involucrados']->cifra);
        $this->assertSame('1 actor', $juntas[$borrador->id]['involucrados']->cifra);
    }

    public function test_de_zonas_solo_consulta_lo_que_se_le_pide(): void
    {
        $this->fitCon($this->zona, 2.5);
        $this->fetCon($this->zona, 2.0);
        $zonas = Zona::all();

        $r = [];
        $consultas = $this->consultas(function () use ($zonas, &$r) {
            $r = Veredictos::deZonas($zonas, ['vtt']);
        });

        $this->assertSame(['vtt'], array_keys($r[$this->zona->id]));
        $this->assertSame(2, $consultas, 'El VTT sale de FIT y FET, y de nada más.');
    }

    public function test_de_zonas_no_hace_mas_consultas_con_mas_zonas(): void
    {
        $claves = ['vtt', 'involucrados', 'frecuentacion'];
        $this->involucradosCon($this->zona, [['Ana', true, true, true]]);
        $this->frecuentacionCon($this->zona, 1500, [120]);
        $zonas  = Zona::all();
        $conUna = $this->consultas(fn() => Veredictos::deZonas($zonas, $claves));

        foreach (range(1, 4) as $n) {
            $otra = $this->otraZona("Zona {$n}");
            $this->involucradosCon($otra, [['Ana', true, true, true]]);
            $this->frecuentacionCon($otra, 1500, [120]);
        }
        $zonas = Zona::all();

        // FIT, FET, las dos configuraciones y las filas de las dos listas.
        $this->assertSame(6, $conUna);
        $this->assertSame($conUna, $this->consultas(fn() => Veredictos::deZonas($zonas, $claves)));
    }

    public function test_de_zonas_sin_zonas_no_falla(): void
    {
        $this->assertSame([], Veredictos::deZonas(Zona::whereKey(0)->get(), ['vtt', 'involucrados']));
    }
}
