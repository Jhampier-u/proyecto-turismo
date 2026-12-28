<?php

namespace Tests\Feature;

use App\Models\Inventario;
use App\Models\Lugar;
use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminZonasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SystemSeeder::class);

        $this->admin = $this->usuarioCon('admin');
    }

    private function usuarioCon(string $rol): User
    {
        return User::factory()->create([
            'role_id' => Role::where('nombre', $rol)->value('id'),
        ]);
    }

    private function datosZona(array $extra = []): array
    {
        return array_merge([
            'nombre'       => 'Zona Nueva',
            'lugar_id'     => DB::table('lugares')->value('id'),
            'jefe_user_id' => $this->usuarioCon('jefe_zona')->id,
        ], $extra);
    }

    /**
     * EstadoZona::progresoDe() resuelve el progreso de todas las zonas de la
     * página con seis consultas fijas (una por matriz). Si alguien volviera a
     * instanciar un EstadoZona por zona dentro de un map, el coste crecería 6
     * consultas por zona además de las fijas de listar zonas.
     *
     * Igual que en DashboardTest: se compara el conteo de consultas de
     * /admin/zonas con 1 zona contra el mismo listado con 5 zonas. Un N+1
     * dispararía ~24 consultas de más; se deja un margen de 3 para no acoplar
     * el test a detalles ajenos (por ejemplo una consulta extra al pintar más
     * filas en la vista).
     */
    public function test_el_numero_de_consultas_no_crece_con_el_numero_de_zonas(): void
    {
        $jefe = $this->usuarioCon('jefe_zona');

        $crearZona = fn(string $nombre) => Zona::create([
            'lugar_id'     => DB::table('lugares')->value('id'),
            'jefe_user_id' => $jefe->id,
            'nombre'       => $nombre,
        ]);

        $crearZona('Zona única');

        DB::enableQueryLog();
        $this->actingAs($this->admin)->get('/admin/zonas')->assertOk();
        $conUnaZona = count(DB::getQueryLog());
        DB::flushQueryLog();

        for ($i = 1; $i <= 4; $i++) {
            $crearZona("Zona extra {$i}");
        }
        // Las inserciones de las zonas extra no son parte de la petición que
        // se mide: se descartan del log antes de la segunda medición.
        DB::flushQueryLog();

        $this->actingAs($this->admin)->get('/admin/zonas')->assertOk();
        $conCincoZonas = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(
            $conUnaZona + 3,
            $conCincoZonas,
            "Con 1 zona hubo {$conUnaZona} consultas y con 5 zonas {$conCincoZonas}. " .
            'El número de consultas no debería crecer con el número de zonas.'
        );
    }

    public function test_no_se_puede_nombrar_jefe_a_quien_no_tiene_ese_rol(): void
    {
        $estudiante = $this->usuarioCon('equipo');

        $this->actingAs($this->admin)
            ->post('/admin/zonas', $this->datosZona(['jefe_user_id' => $estudiante->id]))
            ->assertSessionHasErrors('jefe_user_id');

        $this->assertDatabaseCount('zonas', 0);
    }

    /** El equipo lo elige el jefe: ver MiEquipoTest. */
    public function test_el_admin_no_elige_el_equipo(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/zonas', $this->datosZona(['equipo' => [$this->usuarioCon('equipo')->id]]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('zona_equipo', 0);
        $this->get('/admin/zonas/create')->assertOk()->assertDontSee('equipo[]', false);
    }

    public function test_se_crea_una_zona_valida_sin_descripcion(): void
    {
        // 'descripcion' es nullable: si no viene, validate() no la incluye en el
        // array devuelto y antes se accedía a la clave inexistente.
        $this->actingAs($this->admin)
            ->post('/admin/zonas', $this->datosZona())
            ->assertRedirect(route('admin.zonas.index'));

        $this->assertDatabaseHas('zonas', ['nombre' => 'Zona Nueva', 'descripcion' => null]);
    }

    public function test_el_seeder_de_catalogos_es_idempotente(): void
    {
        $regiones = DB::table('regiones')->count();
        $provincias = DB::table('provincias')->count();
        $categorias = DB::table('categorias_recurso')->count();

        // Antes cada ejecución duplicaba toda la geografía y los catálogos.
        $this->seed(SystemSeeder::class);
        $this->seed(SystemSeeder::class);

        $this->assertSame($regiones, DB::table('regiones')->count());
        $this->assertSame($provincias, DB::table('provincias')->count());
        $this->assertSame($categorias, DB::table('categorias_recurso')->count());
    }

    public function test_el_rol_no_se_puede_asignar_en_masa(): void
    {
        $user = new User(['name' => 'Intruso', 'email' => 'x@y.test', 'role_id' => 1]);

        $this->assertNull($user->role_id);
    }

    /** Ya no se ponen contraseñas ajenas: las cuentas nacen de una invitación. */
    public function test_el_admin_no_crea_cuentas_a_mano(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Nueva', 'email' => 'nueva@uda.edu.ec', 'password' => 'clave-larga-123',
            'password_confirmation' => 'clave-larga-123', 'role_id' => User::ROL_EQUIPO,
        ])->assertStatus(405);

        $this->assertDatabaseMissing('users', ['email' => 'nueva@uda.edu.ec']);
    }

    public function test_una_zona_se_puede_crear_sin_jefe(): void
    {
        $this->actingAs($this->admin)->post('/admin/zonas', ['nombre' => 'Sin jefe', 'lugar_id' => Lugar::first()->id])
            ->assertSessionHasNoErrors();

        $this->assertNull(Zona::where('nombre', 'Sin jefe')->sole()->jefe_user_id);
    }

    public function test_el_registro_publico_ya_no_existe(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
    }

    public function test_la_ruta_de_bootstrap_remoto_ya_no_existe(): void
    {
        $this->get('/__bootstrap?token=loquesea')->assertNotFound();
    }

    /**
     * Route::resource registraba la ruta show de usuarios, lugares y zonas,
     * pero ningún controlador tenía el método: escribir la dirección a mano
     * daba un 500. La auditoría de diciembre de 2026 lo encontró desde el
     * navegador. Ahora la dirección no existe: un error de cliente, no del
     * servidor.
     */
    public function test_las_direcciones_show_del_admin_no_dan_error_de_servidor(): void
    {
        $zona  = Zona::create($this->datosZona());
        $lugar = Lugar::first();

        foreach ([
            "/admin/zonas/{$zona->id}",
            "/admin/users/{$this->admin->id}",
            "/admin/lugares/{$lugar->id}",
        ] as $url) {
            $this->actingAs($this->admin)->get($url)->assertClientError();
        }
    }

    /**
     * Borrar una zona arrastra en cascada sus matrices, su inventario y sus
     * fotos. La confirmación decía solo «¿Eliminar esta zona?»; ahora dice qué
     * se pierde, con los números de esa zona.
     */
    public function test_la_confirmacion_de_borrar_una_zona_dice_lo_que_se_pierde(): void
    {
        $zona = Zona::create($this->datosZona(['nombre' => 'Zona Con Datos']));

        foreach (['Cascada A', 'Cascada B'] as $nombre) {
            Inventario::create([
                'zona_id'             => $zona->id,
                'categoria_id'        => DB::table('categorias_recurso')->whereNotNull('parent_id')->value('id'),
                'creado_por_user_id'  => $this->admin->id,
                'nombre_recurso'      => $nombre,
                'estado_conservacion' => 'Bueno',
            ]);
        }

        $this->actingAs($this->admin)->get('/admin/zonas')
            ->assertOk()
            ->assertSee('¿Eliminar la zona «Zona Con Datos»?')
            ->assertSee('0 de 10 validadas')
            ->assertSee('los 2 recursos de su inventario')
            ->assertSee('no se puede deshacer');
    }

    public function test_con_el_inventario_vacio_la_confirmacion_no_cuenta_cero_recursos(): void
    {
        Zona::create($this->datosZona(['nombre' => 'Zona Vacia']));

        $this->actingAs($this->admin)->get('/admin/zonas')
            ->assertOk()
            ->assertSee('Se borrarán también sus matrices (0 de 10 validadas). Esta acción no se puede deshacer.')
            ->assertDontSee('los 0 recursos');
    }

    public function test_un_solo_miembro_va_en_singular(): void
    {
        $zona = Zona::create($this->datosZona());
        $zona->equipo()->attach($this->usuarioCon('equipo')->id, ['asignado_at' => now()]);

        $this->actingAs($this->admin)->get('/admin/zonas')->assertOk()
            ->assertSee('1 miembro')->assertDontSee('1 miembros');
    }

    /** El admin entra a una zona desde «Zonas»: la barra no debe perderlo. */
    public function test_dentro_de_una_zona_la_barra_marca_zonas(): void
    {
        $zona = Zona::create($this->datosZona());
        $html = $this->actingAs($this->admin)->get(route('operativo.zona.panel', $zona->id))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/border-indigo-600 text-gray-900">\s*Zonas\s*</', $html);
        $this->assertSame(1, substr_count($html, 'border-indigo-600 text-gray-900'));
    }
}
