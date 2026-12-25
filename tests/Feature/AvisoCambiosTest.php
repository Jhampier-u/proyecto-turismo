<?php

namespace Tests\Feature;

use App\Models\Inventario;
use App\Models\Involucrado;
use App\Models\Role;
use App\Models\SitioFrecuentacion;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Un test de servidor no puede cerrar una pestaña. Lo que sí puede afirmar es
 * que el aviso está DENTRO del formulario que guarda -es a él a quien escucha,
 * con closest('form')-, y que quien cambia un valor sin emitir `input` ni
 * `change` lo dice.
 */
class AvisoCambiosTest extends TestCase
{
    use RefreshDatabase;

    private User $jefe;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SystemSeeder::class);

        $this->jefe = User::factory()->create([
            'role_id' => Role::where('nombre', 'jefe_zona')->value('id'),
        ]);

        $this->zona = Zona::create([
            'lugar_id'     => DB::table('lugares')->value('id'),
            'jefe_user_id' => $this->jefe->id,
            'nombre'       => 'Zona de prueba',
        ]);
    }

    /** @return array<string, string> página => action del formulario que guarda */
    private function formularios(): array
    {
        $z = $this->zona->id;

        $actor = Involucrado::create(['zona_id' => $z, 'nombre' => 'Actor', 'orden' => 1]);
        $sitio = SitioFrecuentacion::create(['zona_id' => $z, 'nombre' => 'Sitio', 'orden' => 1, 'det' => 3]);
        $recurso = Inventario::create([
            'zona_id'             => $z,
            'categoria_id'        => DB::table('categorias_recurso')->whereNotNull('parent_id')->value('id'),
            'creado_por_user_id'  => $this->jefe->id,
            'nombre_recurso'      => 'Cascada',
            'estado_conservacion' => 'Bueno',
        ]);

        $formularios = [];

        foreach (['fit', 'fet', 'potencialidad', 'paisaje', 'percepcion', 'valoracion_territorial', 'irritacion', 'concentracion'] as $clave) {
            $formularios[route("operativo.evaluacion_{$clave}.edit", $z)] = route("operativo.evaluacion_{$clave}.update", $z);
        }

        return $formularios + [
            route('operativo.involucrados.create', $z)              => route('operativo.involucrados.store', $z),
            route('operativo.involucrados.edit', [$z, $actor->id])  => route('operativo.involucrados.update', [$z, $actor->id]),
            route('operativo.frecuentacion.create', $z)             => route('operativo.frecuentacion.store', $z),
            route('operativo.frecuentacion.edit', [$z, $sitio->id]) => route('operativo.frecuentacion.update', [$z, $sitio->id]),
            route('operativo.inventarios.create', $z)               => route('operativo.inventarios.store', $z),
            route('operativo.inventarios.edit', [$z, $recurso->id]) => route('operativo.inventarios.update', [$z, $recurso->id]),
        ];
    }

    public function test_cada_formulario_que_guarda_lleva_el_aviso_dentro(): void
    {
        foreach ($this->formularios() as $pagina => $accion) {
            $avisos = $this->avisos($this->actingAs($this->jefe)->get($pagina)->assertOk()->getContent());

            $this->assertCount(1, $avisos, "{$pagina}: tiene que haber un aviso, y solo uno.");
            $this->assertSame($accion, $avisos[0]['accion'], "{$pagina}: el aviso está en otro formulario.");
            $this->assertSame('avisoCambios(false)', $avisos[0]['alpine'], "{$pagina}: recién abierto no hay nada que perder.");
        }
    }

    public function test_tras_un_error_de_validacion_ya_hay_algo_que_perder(): void
    {
        $crear = route('operativo.frecuentacion.create', $this->zona->id);

        $html = $this->actingAs($this->jefe)
            ->from($crear)
            ->followingRedirects()
            ->post(route('operativo.frecuentacion.store', $this->zona->id), ['nombre' => '', 'det' => '4'])
            ->assertOk()
            ->getContent();

        $this->assertSame('avisoCambios(true)', $this->avisos($html)[0]['alpine']);
    }

    /**
     * Asignar a valores[...] o llamar a selectAll() desde un clic no emite
     * `input` ni `change`: sin el evento propio, borrar una respuesta y salir
     * la perdería en silencio.
     */
    public function test_los_clics_que_cambian_datos_avisan(): void
    {
        $vistas = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)
        );

        $clics = 0;

        foreach ($vistas as $fichero) {
            preg_match_all('/@click="([^"]*(?:valores\[[^"]*\]\s*=[^=]|selectAll\()[^"]*)"/', file_get_contents($fichero->getPathname()), $m);

            foreach ($m[1] as $expresion) {
                $clics++;
                $this->assertStringContainsString("\$dispatch('formulario-cambiado')", $expresion, $fichero->getFilename());
            }
        }

        // Tres «Borrar respuesta» más «Todos» y «Ninguno».
        $this->assertSame(5, $clics, 'El patrón ya no encuentra los clics que tenía que vigilar.');
    }

    public function test_el_comportamiento_esta_registrado_antes_de_arrancar_alpine(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $registro = strpos($js, "Alpine.data('avisoCambios'");
        $this->assertNotFalse($registro);
        $this->assertLessThan(strpos($js, 'Alpine.start()'), $registro);
    }

    /** @return list<array{accion: string, alpine: string}> */
    private function avisos(string $html): array
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $avisos = [];

        foreach ((new \DOMXPath($dom))->query('//form//*[@data-aviso-cambios]') as $nodo) {
            $form = $nodo;
            while ($form->nodeName !== 'form') {
                $form = $form->parentNode;
            }
            $avisos[] = ['accion' => $form->getAttribute('action'), 'alpine' => $nodo->getAttribute('x-data')];
        }

        return $avisos;
    }
}
