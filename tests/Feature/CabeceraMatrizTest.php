<?php

namespace Tests\Feature;

use App\Matrices\Registro;
use App\Models\Inventario;
use App\Models\Involucrado;
use App\Models\Role;
use App\Models\SitioFrecuentacion;
use App\Models\User;
use App\Models\VocacionTuristicaTerritorio;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

/** Toda pantalla de una matriz se titula igual: matriz · apartado y, debajo, la zona. */
class CabeceraMatrizTest extends TestCase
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

    private function assertCabecera(string $titulo, string $url): void
    {
        $html = $this->actingAs($this->jefe)->get($url)->assertOk()->getContent();
        $cabecera = Str::between($html, '<header', '</header>');
        $sinEspacios = fn(string $t) => preg_replace('/\s+/u', '', $t);

        $this->assertSame(1, substr_count($cabecera, '<h2'), $url);
        $this->assertStringContainsString(
            $sinEspacios($titulo),
            $sinEspacios(strip_tags(Str::between($cabecera, '<h2', '</h2>'))),
            $url
        );
        // La zona va justo debajo, fuera del título.
        $this->assertStringContainsString(
            $sinEspacios($titulo . $this->zona->nombre),
            $sinEspacios(strip_tags('<header' . $cabecera)),
            $url
        );
    }

    public function test_el_formulario_y_los_resultados_de_cada_matriz(): void
    {
        foreach (Registro::ENTRADAS as $clave => $entrada) {
            if (! isset($entrada['rutas']['editar'], $entrada['rutas']['ver'])) {
                continue;
            }

            // Las matrices dan 404 en sus resultados sin una fila.
            if ($entrada['tipo'] === 'matriz') {
                $entrada['modelo']::create(['zona_id' => $this->zona->id, 'user_id' => $this->jefe->id]);
            }

            $this->assertCabecera("{$entrada['nombre']} · Formulario", route($entrada['rutas']['editar'], $this->zona->id));
            $this->assertCabecera("{$entrada['nombre']} · Resultados", route($entrada['rutas']['ver'], $this->zona->id));
        }
    }

    public function test_la_vocacion_del_territorio(): void
    {
        $this->fitCon($this->zona, 2.0);
        $this->fetCon($this->zona, 2.0);
        VocacionTuristicaTerritorio::registrar($this->zona->id, $this->jefe->id);

        $this->assertCabecera('Vocación del territorio', route('operativo.vtt.final', $this->zona->id));
    }

    public function test_el_alta_y_la_edicion_de_actores_y_sitios(): void
    {
        $this->involucradosCon($this->zona, [['Guías', true, false, false]], 'borrador');
        $this->frecuentacionCon($this->zona, 10, [5], 'borrador');

        foreach ([
            'involucrados'  => ['actor', Involucrado::firstOrFail()],
            'frecuentacion' => ['sitio', SitioFrecuentacion::firstOrFail()],
        ] as $clave => [$cosa, $fila]) {
            $nombre = Registro::ENTRADAS[$clave]['nombre'];

            $this->assertCabecera("{$nombre} · Nuevo {$cosa}", route("operativo.{$clave}.create", $this->zona->id));
            $this->assertCabecera("{$nombre} · Editar {$cosa}", route("operativo.{$clave}.edit", [$this->zona->id, $fila->id]));
        }
    }

    public function test_el_inventario_dice_lo_mismo_que_sus_migas(): void
    {
        $recurso = Inventario::create([
            'zona_id'            => $this->zona->id,
            'categoria_id'       => DB::table('categorias_recurso')->whereNotNull('parent_id')->value('id'),
            'creado_por_user_id' => $this->jefe->id,
            'nombre_recurso'     => 'Laguna Toreadora',
        ]);
        $nombre = Registro::ENTRADAS['inventario']['nombre'];

        $this->assertCabecera($nombre, route('operativo.inventarios.index', $this->zona->id));
        $this->assertCabecera("{$nombre} · Nuevo recurso", route('operativo.inventarios.create', $this->zona->id));

        foreach (['edit' => 'Editar Laguna Toreadora', 'show' => 'Laguna Toreadora'] as $accion => $apartado) {
            $this->assertCabecera("{$nombre} · {$apartado}", route("operativo.inventarios.{$accion}", [$this->zona->id, $recurso->id]));
        }
    }

    public function test_los_botones_de_la_cabecera_siguen_ahi(): void
    {
        foreach ([
            'operativo.evaluacion_potencialidad.edit' => 'Activar todos los campos',
            'operativo.frecuentacion.index'           => '+ Nuevo sitio',
            'operativo.involucrados.index'            => '+ Nuevo actor',
            'operativo.inventarios.index'             => '+ Agregar Recurso',
        ] as $ruta => $boton) {
            $html = $this->actingAs($this->jefe)->get(route($ruta, $this->zona->id))->assertOk()->getContent();

            $this->assertStringContainsString($boton, Str::between($html, '<header', '</header>'), $ruta);
        }
    }

    public function test_ninguna_vista_escribe_su_propio_titulo(): void
    {
        $vistas = glob(resource_path('views/operativo/{evaluacion_*,frecuentacion,involucrados,vtt,inventarios}/*.blade.php'), GLOB_BRACE);
        $this->assertNotEmpty($vistas);

        foreach ($vistas as $vista) {
            $cabecera = Str::between(file_get_contents($vista), '<x-slot name="header">', '</x-slot>');

            $this->assertStringNotContainsString('<h2', $cabecera, $vista);
        }
    }
}
