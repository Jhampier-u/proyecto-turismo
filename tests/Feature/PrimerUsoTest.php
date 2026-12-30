<?php

namespace Tests\Feature;

use App\Models\Inventario;
use App\Models\Involucrado;
use App\Models\Lugar;
use App\Models\Organizacion;
use App\Models\SitioFrecuentacion;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

/** Lo que encontró el recorrido de un municipio que empieza de cero. */
class PrimerUsoTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private Organizacion $cliente;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        Storage::fake(config('filesystems.imagenes', 'public'));
        $this->cliente = $this->cliente('GAD de Gualaceo');
        $this->admin   = $this->persona(User::ROL_ADMIN, $this->cliente);
        $this->actingAs($this->admin);
    }

    private function zona(): Zona
    {
        $zona = $this->zonaDe($this->cliente, $jefe = $this->persona(User::ROL_JEFE, $this->cliente));
        $this->actingAs($jefe);

        return $zona;
    }

    public function test_sin_lugares_la_zona_empieza_por_el_lugar_y_vuelve(): void
    {
        $this->get('/admin/dashboard')->assertSee('Primeros pasos')->assertSee('Crear el lugar')->assertDontSee('Todo al día');
        $this->get('/admin/zonas/create')->assertRedirect('/admin/lugares/create');
        $this->get('/admin/lugares/create')->assertSee('Antes de la zona hace falta el lugar');

        $this->post('/admin/lugares', ['nombre' => 'Centro', 'provincia_id' => DB::table('provincias')->value('id')])
            ->assertRedirect('/admin/zonas/create');
        $lugar = Lugar::where('nombre', 'Centro')->sole();
        $html  = $this->get('/admin/zonas/create')->assertOk()->assertSee('Lugar creado. Ahora, la zona.')->getContent();
        $this->assertMatchesRegularExpression('/<option value="' . $lugar->id . '"\s+selected/', $html);
        $this->get('/admin/dashboard')->assertSee('Crear la zona');

        $this->zonaDe($this->cliente);
        $this->get('/admin/dashboard')->assertDontSee('Primeros pasos')->assertSee('Necesita atención');
        $this->post('/admin/lugares', ['nombre' => 'Otro', 'provincia_id' => DB::table('provincias')->value('id')])
            ->assertRedirect('/admin/lugares');
    }

    public function test_invitar_no_dice_que_todas_tienen_jefe_si_no_hay_zonas(): void
    {
        $this->get('/admin/users')->assertSee('Todavía no hay zonas')->assertDontSee('Todas tienen jefe');
        $this->zonaDe($this->cliente, $this->persona(User::ROL_JEFE, $this->cliente));
        $this->get('/admin/users')->assertSee('Todas tienen jefe');
    }

    public function test_el_nombre_de_la_aplicacion_es_el_mismo_en_todas_partes(): void
    {
        foreach (['.env.example', 'render.yaml'] as $fichero) {
            $texto = file_get_contents(base_path($fichero));
            $this->assertStringContainsString('UDAExplore', $texto);
            $this->assertStringNotContainsString('Gestión Turística', $texto);
        }
    }

    public function test_entran_fotos_de_movil_y_el_rechazo_dice_cual_y_por_que(): void
    {
        $zona  = $this->zona();
        $datos = [
            'nombre_recurso' => 'Cascada', 'descripcion' => 'Una', 'estado_conservacion' => 'Bueno',
            'categoria_id' => DB::table('categorias_recurso')->whereNotNull('parent_id')->value('id'),
            'propietario_id' => DB::table('tipos_propietario')->value('id'),
        ];
        $foto = fn (int $kb, string $tipo = 'image/jpeg', string $nombre = 'a.jpg') => UploadedFile::fake()->create($nombre, $kb, $tipo);
        $url  = "/operativo/zona/{$zona->id}/inventarios";

        $this->post($url, $datos + ['fotos' => [$foto(6000), $foto(900, 'image/webp', 'b.webp')]])->assertSessionHasNoErrors();
        $recurso = Inventario::sole();
        $this->put("{$url}/{$recurso->id}", $datos + ['nuevas_fotos' => [$foto(6000)]])->assertSessionHasNoErrors();

        $this->post($url, $datos + ['fotos' => [$foto(100), $foto(11000)]])->assertSessionHasErrors(['fotos.1' => 'La foto 2 pesa más de 10 MB.']);
        $this->put("{$url}/{$recurso->id}", $datos + ['nuevas_fotos' => [$foto(100, 'application/pdf', 'a.pdf')]])
            ->assertSessionHasErrors(['nuevas_fotos.0' => 'La foto 1 no se puede usar: tiene que ser JPG, PNG o WebP.']);
        foreach (["{$url}/create", "{$url}/{$recurso->id}/edit"] as $pagina) {
            $this->get($pagina)->assertSee('x-data="reducirFotos"', false)->assertDontSee('2MB');
        }
    }

    public function test_la_imagen_de_la_zona_tambien(): void
    {
        $datos = ['nombre' => 'Zona', 'lugar_id' => $this->lugarDe($this->cliente)->id];
        $this->post('/admin/zonas', $datos + ['imagen' => UploadedFile::fake()->create('a.jpg', 11000, 'image/jpeg')])
            ->assertSessionHasErrors(['imagen' => 'La imagen pesa más de 10 MB.']);
        $this->post('/admin/zonas', $datos + ['imagen' => UploadedFile::fake()->create('a.jpg', 6000, 'image/jpeg')])->assertSessionHasNoErrors();
    }

    public function test_no_se_repite_un_actor_ni_un_sitio_en_la_misma_zona(): void
    {
        $zona = $this->zona();
        $otra = $this->zonaDe($this->cliente, auth()->user(), 'Otra');

        foreach ([['involucrados', Involucrado::class, [], 'actor'], ['frecuentacion', SitioFrecuentacion::class, ['det' => 5], 'sitio']] as [$ruta, $modelo, $extra, $uno]) {
            $url = "/operativo/zona/{$zona->id}/{$ruta}";
            $this->post($url, ['nombre' => 'Alcaldía'] + $extra)->assertSessionHasNoErrors();
            $this->post($url, ['nombre' => ' ALCALDÍA '] + $extra)->assertSessionHasErrors(['nombre' => "Ya hay un {$uno} con ese nombre en esta zona."]);
            $this->post("/operativo/zona/{$otra->id}/{$ruta}", ['nombre' => 'Alcaldía'] + $extra)->assertSessionHasNoErrors();
            $this->post($url, ['nombre' => 'Junta'] + $extra)->assertSessionHasNoErrors();

            $junta = $modelo::where('nombre', 'Junta')->sole();
            $this->put("{$url}/{$junta->id}", ['nombre' => 'alcaldía'] + $extra)->assertSessionHasErrors('nombre');
            $this->put("{$url}/{$junta->id}", ['nombre' => 'JUNTA'] + $extra)->assertSessionHasNoErrors();

            // Las que ya se repetían se siguen pudiendo editar.
            $vieja = $modelo::create(['zona_id' => $zona->id, 'nombre' => 'Alcaldía'] + $extra);
            $this->put("{$url}/{$vieja->id}", ['nombre' => 'Alcaldía'] + $extra)->assertSessionHasNoErrors();
        }
    }
}
