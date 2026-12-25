<?php

namespace Tests\Feature;

use App\Matrices\Frecuentacion;
use App\Matrices\Potencialidad;
use App\Matrices\ValoracionTerritorial;
use App\Models\EvaluacionPaisaje;
use App\Models\EvaluacionValoracionTerritorial;
use App\Models\Role;
use App\Models\User;
use App\Models\VocacionTuristicaTerritorio;
use App\Models\Zona;
use App\Servicios\FichaZona;
use App\Servicios\Veredictos;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

/** La misma cifra y el mismo rango, escritos igual donde sea que se lean. */
class CifrasTest extends TestCase
{
    use RefreshDatabase;
    use CreaEvaluacionesValidadas;

    private User $jefe;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);

        $this->jefe = User::factory()->create(['role_id' => Role::where('nombre', 'jefe_zona')->value('id')]);
        $this->zona = Zona::create([
            'lugar_id'     => DB::table('lugares')->value('id'),
            'jefe_user_id' => $this->jefe->id,
            'nombre'       => 'Zona de prueba',
        ]);
    }

    private function pagina(string $ruta): string
    {
        return $this->actingAs($this->jefe)->get(route($ruta, $this->zona->id))->assertOk()->getContent();
    }

    /** Si se lee 1.10, tiene que clasificarse como 1.10. */
    public function test_el_vtt_se_clasifica_con_los_decimales_que_se_ensenan(): void
    {
        $this->assertSame('Baja Vocación Turística', VocacionTuristicaTerritorio::vocacionPara(1.0949));
        $this->assertSame('Mediana Vocación Turística', VocacionTuristicaTerritorio::vocacionPara(1.0951));
        $this->assertSame('Mediana Vocación Turística', VocacionTuristicaTerritorio::vocacionPara(2.0949));
        $this->assertSame('Alta Vocación Turística', VocacionTuristicaTerritorio::vocacionPara(2.0951));
    }

    /** Un 2.999 se lee «3.00»: no puede quedar en el escenario de abajo. */
    public function test_paisaje_se_clasifica_con_los_decimales_que_se_ensenan(): void
    {
        $escenario = fn(float $total) => (new EvaluacionPaisaje)->forceFill(['paisaje_total' => $total])->escenario['nombre'];
        $lectura   = fn(float $media) => (new EvaluacionPaisaje)->forceFill(['ep_promedio' => $media])->lecturaDe('ep');

        $this->assertSame($escenario(3.0), $escenario(2.995));
        $this->assertSame($escenario(2.5), $escenario(2.994));
        $this->assertNotSame($escenario(2.994), $escenario(2.995));

        $this->assertSame('Alto', $lectura(3.995));
        $this->assertSame('Medianamente Alto', $lectura(3.994));
    }

    public function test_potencialidad_se_clasifica_con_los_decimales_que_se_ensenan(): void
    {
        $this->assertSame(Potencialidad::CUADRANTES['alto'], Potencialidad::cuadrante(0.9951, 0.9951));
        $this->assertSame(Potencialidad::CUADRANTES['bajo'], Potencialidad::cuadrante(0.9949, 0.9949));
    }

    /** JS redondea 0.995 a «0.99» y PHP a «1.00»: el gráfico recibe la cifra hecha. */
    public function test_el_grafico_de_potencialidad_recibe_la_cifra_redondeada(): void
    {
        \App\Models\EvaluacionPotencialidad::forceCreate([
            'zona_id' => $this->zona->id, 'user_id' => $this->jefe->id, 'estado' => 'borrador',
            'fn_total' => 1.234, 'fx_total' => 0.995,
        ]);

        $html = $this->pagina('operativo.evaluacion_potencialidad.ponderacion');

        $this->assertStringContainsString('const fn = 1.23;', $html);
        $this->assertMatchesRegularExpression('/const fx = 1(\.0)?;/', $html);
    }

    public function test_valoracion_se_clasifica_con_los_decimales_que_se_ensenan(): void
    {
        $this->assertSame('Territorio a Priorizar para el Turismo IV', EvaluacionValoracionTerritorial::cuadranteDe(0.9951, 0.9951));
        $this->assertSame('Territorio No Apto para el Turismo', EvaluacionValoracionTerritorial::cuadranteDe(0.9949, 0.9949));
        $this->assertSame('Territorio No Apto para el Turismo', EvaluacionValoracionTerritorial::cuadranteDe(null, null));
    }

    public function test_los_rangos_del_vtt_no_dejan_huecos(): void
    {
        $this->assertSame(
            ['baja' => 'menos de 1.1', 'mediana' => 'de 1.1 a menos de 2.1', 'alta' => '2.1 o más'],
            VocacionTuristicaTerritorio::rangos()
        );
    }

    public function test_la_pagina_del_vtt_ensena_dos_decimales_y_los_rangos_reales(): void
    {
        $this->fitCon($this->zona, 1.975);
        $this->fetCon($this->zona, 1.5);
        VocacionTuristicaTerritorio::registrar($this->zona->id, $this->jefe->id);

        $html = $this->pagina('operativo.vtt.final');

        foreach (['1.98', '1.50', '1.79', ...VocacionTuristicaTerritorio::rangos()] as $esperado) {
            $this->assertStringContainsStringIgnoringCase($esperado, $html);
        }

        // El medidor marca los cortes con los que de verdad se clasifica.
        $this->assertStringContainsString('>1.1</text>', $html);
        $this->assertStringContainsString('>2.1</text>', $html);

        foreach (['1.785', '1.975', 'De 0 a 1'] as $viejo) {
            $this->assertStringNotContainsString($viejo, $html);
        }
    }

    public function test_la_leyenda_de_valoracion_territorial_incluye_el_corte(): void
    {
        $this->actingAs($this->jefe)->post(
            route('operativo.evaluacion_valoracion_territorial.edit', $this->zona->id),
            array_fill_keys(array_keys(ValoracionTerritorial::todos()), 1)
        )->assertSessionHasNoErrors();

        $html = $this->pagina('operativo.evaluacion_valoracion_territorial.ponderacion');

        $this->assertStringContainsString('CT ≥ 1 · UC ≥ 1', $html);
        $this->assertStringNotContainsString('&gt; 1', $html);
    }

    public function test_los_datos_de_frecuentacion_se_escriben_sin_coma_ni_ceros_de_relleno(): void
    {
        $this->assertSame("1\u{00A0}500", Frecuentacion::dato(1500));
        $this->assertSame('0.25', Frecuentacion::dato(0.25));
        $this->assertSame('10', Frecuentacion::dato(10));
        $this->assertSame('0', Frecuentacion::dato(0));
        $this->assertSame("1\u{00A0}234.5000", Frecuentacion::indice(1234.5));
    }

    public function test_las_paginas_de_frecuentacion_separan_los_miles_con_espacio(): void
    {
        $this->frecuentacionCon($this->zona, 1500, [3000]);

        foreach (['operativo.frecuentacion.resultados', 'operativo.frecuentacion.index'] as $ruta) {
            // Sin los campos: su value es el número crudo, para poder editarlo.
            $texto = strip_tags($this->pagina($ruta));

            // En el formulario la ST solo está en su campo.
            if ($ruta === 'operativo.frecuentacion.resultados') {
                $this->assertStringContainsString("1\u{00A0}500", $texto, $ruta);
            }
            $this->assertStringContainsString("3\u{00A0}000", $texto, $ruta);
            $this->assertDoesNotMatchRegularExpression('/1,500|3,000|\b1500\b|\b3000\b/', $texto, $ruta);
        }
    }

    public function test_la_ficha_y_el_veredicto_escriben_la_frecuentacion_igual(): void
    {
        $this->frecuentacionCon($this->zona, 2, [3000]);

        $filas = collect(FichaZona::datos($this->zona->fresh())['secciones'])
            ->firstWhere('clave', 'frecuentacion')['filas'];

        $this->assertSame(['Sitio 1', "3\u{00A0}000", "1\u{00A0}500.0000"], $filas[0]);
        $this->assertSame(['ÍEFT del territorio (ST 2)', '', "1\u{00A0}500.0000"], $filas[1]);
        $this->assertSame("1\u{00A0}500.0000", Veredictos::deZona($this->zona->fresh())['frecuentacion']->cifra);
    }
}
