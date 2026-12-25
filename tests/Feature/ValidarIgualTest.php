<?php

namespace Tests\Feature;

use App\Http\Controllers\Operativo\EvaluacionZonaController;
use App\Matrices\Concentracion;
use App\Matrices\Fet;
use App\Matrices\Fit;
use App\Matrices\Irritacion;
use App\Matrices\Paisaje;
use App\Matrices\Percepcion;
use App\Matrices\Registro;
use App\Matrices\ValoracionTerritorial;
use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

/** Validar se llama, se ve y se contesta igual en las ocho matrices y en las dos listas. */
class ValidarIgualTest extends TestCase
{
    use RefreshDatabase;
    use CreaEvaluacionesValidadas;

    private const AVISO = 'Matriz validada. El equipo ya no puede editarla.';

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

    /** @return array<string, array<string, mixed>> clave de matriz => formulario completo */
    private function completas(): array
    {
        $en = fn(array $campos, int $valor) => array_fill_keys($campos, $valor);
        $potencialidad = ['rn_agua_lagos', 'rn_agua_rios', 'i_transporte'];

        return [
            'fit'                    => $en(array_keys(Fit::todos()), 3),
            'fet'                    => $en(array_keys(Fet::todos()), 3),
            'potencialidad'          => ['campos' => $potencialidad] + $en($potencialidad, 1),
            'paisaje'                => $en(array_keys(Paisaje::todos()), 3),
            'valoracion_territorial' => $en(array_keys(ValoracionTerritorial::todos()), 1),
            'percepcion'             => $en(array_keys(Percepcion::todos()), 2),
            'irritacion'             => $en(array_keys(Irritacion::ETIQUETAS), 5),
            'concentracion'          => $en(Concentracion::campos(), 1),
        ];
    }

    private function ruta(string $clave, string $cual): string
    {
        return route(Registro::ENTRADAS[$clave]['rutas'][$cual], $this->zona->id);
    }

    /** El <button> que valida, buscado por $xpath en la página. */
    private function assertEsElBotonValidar(string $html, string $xpath, string $clave): void
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $botones = (new \DOMXPath($dom))->query($xpath);

        $this->assertSame(1, $botones->length, $clave);
        $this->assertSame('Validar', trim($botones->item(0)->textContent), $clave);
        $this->assertStringContainsString('bg-indigo-600', $botones->item(0)->getAttribute('class'), $clave);
    }

    private function assertLlegaConElAviso(string $clave, string $url, array $datos): void
    {
        $this->actingAs($this->jefe)->post($url, $datos)
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->ruta($clave, 'ver'));

        $html = $this->get($this->ruta($clave, 'ver'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, self::AVISO), "{$clave}: el aviso se pinta una vez.");
    }

    public function test_validar_una_matriz_lleva_a_sus_resultados_con_el_aviso(): void
    {
        $this->assertSame(self::AVISO, EvaluacionZonaController::VALIDADA);

        foreach ($this->completas() as $clave => $datos) {
            // El formulario de cada matriz envía a su propia URL de edición.
            $this->assertLlegaConElAviso($clave, $this->ruta($clave, 'editar'), $datos + ['accion_estado' => 'confirmado']);
        }
    }

    public function test_validar_una_lista_lleva_a_sus_resultados_con_el_aviso(): void
    {
        $this->involucradosCon($this->zona, [['Junta parroquial', true, true, true]], 'borrador');
        $this->frecuentacionCon($this->zona, 120, [30], 'borrador');

        foreach (['involucrados', 'frecuentacion'] as $clave) {
            $this->assertLlegaConElAviso($clave, route("operativo.{$clave}.validar", $this->zona->id), []);
        }
    }

    public function test_el_aviso_se_ve_aunque_no_haya_resultados(): void
    {
        foreach (['fit', 'fet', 'potencialidad', 'paisaje', 'valoracion_territorial', 'percepcion', 'irritacion', 'concentracion', 'involucrados', 'frecuentacion'] as $clave) {
            // Las matrices dan 404 sin fila: una vacía es «a medias».
            if (Registro::ENTRADAS[$clave]['tipo'] === 'matriz') {
                Registro::ENTRADAS[$clave]['modelo']::create(['zona_id' => $this->zona->id, 'user_id' => $this->jefe->id]);
            }

            $html = $this->actingAs($this->jefe)->withSession(['success' => self::AVISO])
                ->get($this->ruta($clave, 'ver'))->assertOk()->getContent();

            $this->assertStringContainsString('sin resultados', $html, $clave);
            $this->assertStringContainsString(self::AVISO, $html, $clave);
        }
    }

    public function test_el_boton_de_los_formularios_es_el_mismo(): void
    {
        foreach (array_keys($this->completas()) as $clave) {
            $html = $this->actingAs($this->jefe)->get($this->ruta($clave, 'editar'))->assertOk()->getContent();

            $this->assertEsElBotonValidar($html, "//button[@value='confirmado']", $clave);
        }
    }

    public function test_el_boton_de_las_listas_es_el_mismo(): void
    {
        $this->involucradosCon($this->zona, [['Junta parroquial', true, true, true]], 'borrador');
        $this->frecuentacionCon($this->zona, 120, [30], 'borrador');

        foreach (['involucrados', 'frecuentacion'] as $clave) {
            $html = $this->actingAs($this->jefe)->get($this->ruta($clave, 'editar'))->assertOk()->getContent();
            $accion = route("operativo.{$clave}.validar", $this->zona->id);

            $this->assertEsElBotonValidar($html, "//form[@action='{$accion}']//button", $clave);
        }
    }

    public function test_ninguna_vista_usa_los_nombres_antiguos(): void
    {
        $vistas = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($vistas as $vista) {
            foreach (['Validar y Finalizar', 'Validar y Cerrar', 'Confirmar evaluación'] as $viejo) {
                $this->assertStringNotContainsStringIgnoringCase($viejo, file_get_contents($vista->getPathname()), $vista->getPathname());
            }

            $this->assertStringNotContainsString('Guardar Borrador', file_get_contents($vista->getPathname()), $vista->getPathname());
        }
    }

    public function test_el_error_de_matriz_cerrada_se_pinta_una_vez(): void
    {
        foreach (array_keys($this->completas()) as $clave) {
            $html = $this->actingAs($this->jefe)->withSession(['error' => 'Está cerrada.'])
                ->get($this->ruta($clave, 'editar'))->assertOk()->getContent();

            $this->assertSame(1, substr_count($html, 'Está cerrada.'), $clave);
        }
    }

    public function test_potencialidad_sin_campos_activos_no_se_valida(): void
    {
        $url = $this->ruta('potencialidad', 'editar');

        $this->actingAs($this->jefe)->post($url, ['accion_estado' => 'confirmado'])
            ->assertSessionHasErrors(['campos' => 'Activa al menos un campo antes de validar.']);
        $this->assertDatabaseCount('evaluaciones_potencialidad', 0);
        $this->get($url)->assertSee('Activa al menos un campo antes de validar.');
    }

    public function test_potencialidad_en_borrador_se_queda_y_al_validar_va_a_resultados(): void
    {
        $datos = $this->completas()['potencialidad'];
        $url   = $this->ruta('potencialidad', 'editar');

        $this->actingAs($this->jefe)->post($url, $datos)->assertRedirect($url);
        $this->actingAs($this->jefe)->post($url, $datos + ['accion_estado' => 'confirmado'])
            ->assertRedirect($this->ruta('potencialidad', 'ver'));
    }
}
