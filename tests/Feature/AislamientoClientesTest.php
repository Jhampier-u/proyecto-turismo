<?php

namespace Tests\Feature;

use App\Models\Inventario;
use App\Models\Involucrado;
use App\Models\Invitacion;
use App\Models\Lugar;
use App\Models\Organizacion;
use App\Models\SitioFrecuentacion;
use App\Models\SolicitudValidacion;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

/** Lo de un cliente no lo ve, ni lo toca, nadie de otro. */
class AislamientoClientesTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private Organizacion $ajeno;
    private Organizacion $propio;
    private Zona $zonaAjena;
    private User $jefeAjeno;
    private array $ids;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);

        $this->propio = $this->cliente('Municipio propio');
        $this->ajeno  = $this->cliente('Municipio ajeno');

        $this->jefeAjeno = $this->persona(User::ROL_JEFE, $this->ajeno, ['name' => 'Jefe Ajeno']);
        $this->zonaAjena = $this->zonaDe($this->ajeno, $this->jefeAjeno, 'Zona Ajena');

        $inventario = Inventario::create([
            'zona_id' => $this->zonaAjena->id, 'creado_por_user_id' => $this->jefeAjeno->id, 'nombre_recurso' => 'Cascada',
            'categoria_id' => DB::table('categorias_recurso')->whereNotNull('parent_id')->value('id'), 'estado_conservacion' => 'Bueno',
        ]);
        $actor = Involucrado::create(['zona_id' => $this->zonaAjena->id, 'nombre' => 'Actor']);
        $sitio = SitioFrecuentacion::create(['zona_id' => $this->zonaAjena->id, 'nombre' => 'Sitio', 'det' => 1]);

        $invitacion = new Invitacion(['organizacion_id' => $this->ajeno->id, 'role_id' => User::ROL_EQUIPO, 'zona_id' => $this->zonaAjena->id, 'email' => 'ajeno@ejemplo.test']);
        $invitacion->enlaceNuevo();

        $this->ids = [
            'zona' => $this->zonaAjena->id, 'user' => $this->jefeAjeno->id, 'lugare' => $this->zonaAjena->lugar_id,
            'curso' => ($curso = \App\Models\Curso::forceCreate(['organizacion_id' => $this->ajeno->id, 'titulo' => 'Curso', 'horas' => 1]))->id,
            'certificado' => \App\Models\Certificado::create([
                'curso_id' => $curso->id, 'user_id' => $this->jefeAjeno->id, 'organizacion_id' => $this->ajeno->id, 'nombre' => 'X', 'organizacion' => 'X',
                'curso' => 'Curso', 'modalidad' => 'linea', 'horas' => 1, 'desde' => '2027-01-01', 'hasta' => '2027-01-01',
            ])->id,
            'tutoria' => \App\Models\Tutoria::forceCreate(['organizacion_id' => $this->ajeno->id, 'user_id' => $this->jefeAjeno->id, 'tema' => 'X'])->id,
            'cliente' => $this->ajeno->id, 'invitacion' => $invitacion->id, 'inventario' => $inventario->id, 'actor' => $actor->id, 'sitio' => $sitio->id,
            'solicitud' => SolicitudValidacion::create(['zona_id' => $this->zonaAjena->id, 'matriz' => 'fit', 'clave_abierta' => 'x'])->id,
            'matriz' => array_key_first(\App\Matrices\Producto\Catalogo::ENTRADAS), 'evaluacion' => 1,
        ];
    }

    /** Recorre las rutas reales: una nueva entra sola en la comprobación. */
    public function test_ninguna_ruta_con_un_id_de_otro_cliente_se_abre(): void
    {
        $ajenas = ['zona', 'user', 'lugare', 'cliente', 'invitacion', 'curso', 'certificado', 'tutoria'];
        $rutas  = collect(Route::getRoutes())->filter(fn ($r) =>
            in_array('auth', $r->gatherMiddleware(), true) && array_intersect($r->parameterNames(), $ajenas) !== []
        );
        $this->assertGreaterThan(60, $rutas->count());

        foreach ([User::ROL_ADMIN, User::ROL_JEFE, User::ROL_EQUIPO] as $rol) {
            $this->actingAs($this->persona($rol, $this->propio));

            foreach ($rutas as $ruta) {
                $url = '/' . preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $this->ids[$m[1]], $ruta->uri());

                foreach (array_diff($ruta->methods(), ['HEAD']) as $metodo) {
                    $estado = $this->call($metodo, $url)->status();
                    $this->assertContains($estado, [403, 404], "Rol {$rol}: {$metodo} {$url} respondió {$estado}.");
                }
            }
        }

        $this->assertDatabaseHas('zonas', ['id' => $this->zonaAjena->id]);
        $this->assertDatabaseHas('users', ['id' => $this->jefeAjeno->id]);
        $this->assertDatabaseHas('inventarios', ['id' => $this->ids['inventario']]);
    }

    /** Los hijos se piden desde una zona propia: el id ajeno va detrás. */
    public function test_un_recurso_ajeno_no_se_abre_desde_una_zona_propia(): void
    {
        $jefe = $this->persona(User::ROL_JEFE, $this->propio);
        $zona = $this->zonaDe($this->propio, $jefe, 'Zona Propia');
        $this->actingAs($jefe);

        foreach (["inventarios/{$this->ids['inventario']}", "inventarios/{$this->ids['inventario']}/edit",
            "involucrados/{$this->ids['actor']}/editar", "frecuentacion/{$this->ids['sitio']}/editar"] as $resto) {
            $this->get("/operativo/zona/{$zona->id}/{$resto}")->assertNotFound();
        }
    }

    public function test_las_listas_del_admin_solo_traen_lo_suyo(): void
    {
        $this->zonaDe($this->propio, $this->persona(User::ROL_JEFE, $this->propio, ['name' => 'Jefe Propio']), 'Zona Propia');
        $this->actingAs($this->persona(User::ROL_ADMIN, $this->propio));

        foreach (['/admin/dashboard', '/admin/zonas', '/admin/users', '/admin/lugares', '/admin/zonas/create'] as $url) {
            $this->get($url)->assertOk()->assertSee('Propi')->assertDontSee('Ajen');
        }
    }

    public function test_no_se_puede_asignar_el_lugar_ni_el_jefe_de_otro(): void
    {
        $this->actingAs($this->persona(User::ROL_ADMIN, $this->propio));

        $this->post('/admin/zonas', [
            'nombre' => 'Intento', 'lugar_id' => $this->zonaAjena->lugar_id, 'jefe_user_id' => $this->jefeAjeno->id,
        ])->assertSessionHasErrors(['lugar_id', 'jefe_user_id']);

        $this->assertDatabaseMissing('zonas', ['nombre' => 'Intento']);
    }

    public function test_lo_que_crea_el_admin_queda_en_su_organizacion(): void
    {
        $this->actingAs($this->persona(User::ROL_ADMIN, $this->propio));

        // El mismo lugar que ya tiene el otro cliente.
        $datos = ['nombre' => $this->zonaAjena->lugar->nombre ?? 'Lugar de Zona Ajena', 'provincia_id' => DB::table('provincias')->value('id')];
        $this->post('/admin/lugares', $datos)->assertSessionHasNoErrors();
        $this->post('/admin/lugares', $datos)->assertSessionHasErrors(['nombre' => 'Ya tienes un lugar con ese nombre en esa provincia.']);

        $this->post('/admin/invitaciones', ['email' => 'nueva@ejemplo.test', 'organizacion_id' => $this->ajeno->id])->assertSessionHasNoErrors();
        $this->assertSame($this->propio->id, Invitacion::sole()->organizacion_id);
        $this->post('/admin/invitaciones', ['email' => 'otra@ejemplo.test', 'zona_id' => $this->zonaAjena->id])->assertSessionHasErrors('zona_id');
        $jefe = $this->persona(User::ROL_JEFE, $this->propio);

        $this->post('/admin/zonas', ['nombre' => 'Nueva zona', 'lugar_id' => Lugar::sole()->id, 'jefe_user_id' => $jefe->id])->assertSessionHasNoErrors();

        $this->assertSame($this->propio->id, Lugar::sole()->organizacion_id);
        $this->assertSame($this->propio->id, Zona::sole()->organizacion_id);
    }

    /**
     * Con actingAs() el usuario ya está cargado. Una petición real lo saca de
     * la sesión, y ese es el camino en el que el filtro podría llegar tarde.
     */
    public function test_el_filtro_tambien_actua_con_una_sesion_real(): void
    {
        $this->persona(User::ROL_ADMIN, $this->propio, ['email' => 'admin@propio.test']);
        $this->post('/login', ['email' => 'admin@propio.test', 'password' => 'password'])->assertRedirect();

        foreach (['/admin/zonas', '/admin/users'] as $url) {
            Auth::forgetGuards();
            $this->get($url)->assertOk()->assertDontSee('Ajen');
        }

        Auth::forgetGuards();
        $this->get("/admin/users/{$this->jefeAjeno->id}/edit")->assertNotFound();
        Auth::forgetGuards();
        $this->assertSame(0, Zona::count());
    }

    public function test_suspender_echa_a_quien_ya_habia_entrado_y_no_deja_volver(): void
    {
        $jefe = $this->persona(User::ROL_JEFE, $this->propio, ['email' => 'jefe@propio.test']);
        $this->post('/login', ['email' => 'jefe@propio.test', 'password' => 'password']);
        $this->get('/mis-zonas')->assertOk();

        $this->propio->forceFill(['activa' => false])->save();

        Auth::forgetGuards();
        $this->get('/mis-zonas')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'jefe@propio.test', 'password' => 'password']);
        Auth::forgetGuards();
        $this->get('/mis-zonas')->assertRedirect(route('login'));
        $this->assertGuest();

        // Al otro cliente no le afecta.
        $this->actingAs($this->jefeAjeno)->get('/mis-zonas')->assertOk();
    }
}
