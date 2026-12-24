<?php

namespace Tests\Feature;

use App\Models\Inventario;
use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Tras un error de validación, el inventario devuelve lo que se había escrito.
 * El error se provoca con un fichero que no es imagen: así todos los demás
 * campos pueden ir rellenos y válidos.
 */
class InventarioConservaLoEscritoTest extends TestCase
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

    public function test_al_crear_vuelve_cada_campo(): void
    {
        $escrito = $this->escrito();

        $dom = $this->enviarConError('store', $escrito);

        $this->assertVuelve($dom, $escrito);
    }

    public function test_al_editar_vuelve_lo_escrito_y_no_lo_guardado(): void
    {
        $recurso = $this->recurso();
        $escrito = $this->escrito();

        $dom = $this->enviarConError('update', $escrito, $recurso);

        $this->assertVuelve($dom, $escrito);
    }

    public function test_al_editar_un_campo_vaciado_sigue_vacio(): void
    {
        $recurso = $this->recurso();
        $escrito = ['ubicacion_detallada' => '', 'accesibilidad' => ''] + $this->escrito();

        $dom = $this->enviarConError('update', $escrito, $recurso);

        $this->assertVuelve($dom, $escrito);
    }

    public function test_al_editar_sin_haber_fallado_se_ve_lo_guardado(): void
    {
        $recurso = $this->recurso();

        $html = $this->actingAs($this->jefe)
            ->get(route('operativo.inventarios.edit', [$this->zona->id, $recurso->id]))
            ->assertOk()
            ->getContent();

        $this->assertVuelve($this->dom($html), $recurso->only(array_keys($this->escrito())));
    }

    public function test_una_categoria_inexistente_o_manipulada_no_revienta(): void
    {
        $recurso = $this->recurso();

        foreach (['999999', 'abc', '99999999999999999999', ['1']] as $categoria) {
            $escrito = ['categoria_id' => $categoria] + $this->escrito();

            foreach (['store' => null, 'update' => $recurso] as $accion => $sobre) {
                $dom = $this->enviarConError($accion, $escrito, $sobre);

                $this->assertSame([], $this->elegidas($dom, 'id="cat_padre"'));
                $this->assertSame([], $this->elegidas($dom, 'name="categoria_id"'));
            }
        }
    }

    /** exists() acepta un array de ids válidos; la base, no. */
    public function test_un_array_de_ids_validos_se_rechaza_y_no_revienta(): void
    {
        $recurso = $this->recurso();
        $rutas   = [
            ['post', route('operativo.inventarios.store', $this->zona->id)],
            ['put', route('operativo.inventarios.update', [$this->zona->id, $recurso->id])],
        ];

        foreach (['categoria_id', 'propietario_id'] as $campo) {
            foreach ($rutas as [$verbo, $url]) {
                $datos = $this->escrito();

                $this->actingAs($this->jefe)
                    ->$verbo($url, [$campo => [$datos[$campo]]] + $datos)
                    ->assertSessionHasErrors($campo);
            }
        }

        $this->assertDatabaseCount('inventarios', 1);
    }

    /** Valores que no coinciden con ningún predeterminado ni con lo guardado. */
    private function escrito(): array
    {
        [$primero, $segundo] = DB::table('categorias_recurso')->whereNull('parent_id')->orderBy('id')->pluck('id')->all();
        $subtipo = DB::table('categorias_recurso')->where('parent_id', $segundo)->orderByDesc('id')->value('id');

        return [
            'categoria_id'           => (string) $subtipo,
            'nombre_recurso'         => 'Laguna "Azul" <norte>',
            'propietario_id'         => (string) DB::table('tipos_propietario')->orderByDesc('id')->value('id'),
            'estado_conservacion'    => 'Malo',
            'ubicacion_detallada'    => 'Kilómetro 7, margen izquierda',
            'descripcion'            => "Primera línea\nSegunda línea",
            'accesibilidad'          => 'Trocha de tierra',
            'equipamiento_servicios' => 'Un mirador',
        ];
    }

    /** Un recurso guardado cuyo tipo es otro que el de escrito(). */
    private function recurso(): Inventario
    {
        $primero = DB::table('categorias_recurso')->whereNull('parent_id')->orderBy('id')->value('id');

        return Inventario::create([
            'zona_id'                => $this->zona->id,
            'categoria_id'           => DB::table('categorias_recurso')->where('parent_id', $primero)->orderBy('id')->value('id'),
            'propietario_id'         => DB::table('tipos_propietario')->orderBy('id')->value('id'),
            'creado_por_user_id'     => $this->jefe->id,
            'nombre_recurso'         => 'Cascada',
            'estado_conservacion'    => 'Regular',
            'ubicacion_detallada'    => 'Sector sur',
            'descripcion'            => 'Lo guardado',
            'accesibilidad'          => 'Asfalto',
            'equipamiento_servicios' => 'Ninguno',
        ]);
    }

    private function enviarConError(string $accion, array $datos, ?Inventario $recurso = null): \DOMXPath
    {
        $fichero = UploadedFile::fake()->create('nota.txt', 1, 'text/plain');
        $z       = $this->zona->id;

        $peticion = $this->actingAs($this->jefe)->followingRedirects();

        $respuesta = $recurso
            ? $peticion->from(route('operativo.inventarios.edit', [$z, $recurso->id]))
                ->put(route('operativo.inventarios.update', [$z, $recurso->id]), $datos + ['nuevas_fotos' => [$fichero]])
            : $peticion->from(route('operativo.inventarios.create', $z))
                ->post(route('operativo.inventarios.store', $z), $datos + ['fotos' => [$fichero]]);

        $html = $respuesta->assertOk()->getContent();

        $this->assertStringContainsString('Revisa los siguientes campos', $html, "{$accion}: no hubo error que probar.");

        return $this->dom($html);
    }

    private function dom(string $html): \DOMXPath
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);

        return new \DOMXPath($dom);
    }

    /** Los value de las <option selected> del select que cumple el atributo. */
    private function elegidas(\DOMXPath $dom, string $atributo): array
    {
        $valores = [];

        foreach ($dom->query("//select[@{$atributo}]/option[@selected]") as $opcion) {
            $valores[] = $opcion->getAttribute('value');
        }

        return $valores;
    }

    private function assertVuelve(\DOMXPath $dom, array $esperado): void
    {
        // Si mañana se añade un campo al formulario, tiene que entrar aquí.
        $nombres = [];

        foreach ($dom->query('//form[@enctype]//*[@name and not(@type="hidden") and not(@type="file") and not(self::button)]') as $campo) {
            $nombres[] = $campo->getAttribute('name');
        }

        $this->assertEqualsCanonicalizing(array_keys($esperado), $nombres);

        foreach ($esperado as $nombre => $valor) {
            $campo = $dom->query("//form[@enctype]//*[@name='{$nombre}']")->item(0);

            match ($campo->nodeName) {
                'select'   => $this->assertSame([(string) $valor], $this->elegidas($dom, "name=\"{$nombre}\""), $nombre),
                'textarea' => $this->assertSame((string) $valor, $campo->textContent, $nombre),
                default    => $this->assertSame((string) $valor, $campo->getAttribute('value'), $nombre),
            };
        }

        $tipo = DB::table('categorias_recurso')->where('id', $esperado['categoria_id'])->value('parent_id');

        $this->assertSame([(string) $tipo], $this->elegidas($dom, 'id="cat_padre"'), 'tipo');
        $this->assertSame(
            DB::table('categorias_recurso')->where('parent_id', $tipo)->count(),
            $dom->query('//select[@id="cat_hijo" and not(@disabled)]/option[@value!=""]')->length,
            'subtipos del tipo elegido'
        );
    }
}
