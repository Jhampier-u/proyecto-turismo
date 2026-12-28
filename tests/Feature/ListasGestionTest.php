<?php

namespace Tests\Feature;

use App\Matrices\Producto\Catalogo;
use App\Matrices\Registro;
use App\Models\EvaluacionProducto;
use App\Models\Lugar;
use App\Models\Organizacion;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaClientes;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class ListasGestionTest extends TestCase
{
    use CreaClientes, CreaEvaluacionesValidadas, RefreshDatabase;

    private Organizacion $cliente;
    private User $admin;
    private User $jefe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->cliente = $this->cliente('GAD de Cuenca');
        $this->admin   = $this->persona(User::ROL_ADMIN, $this->cliente, ['name' => 'Admin']);
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente, ['name' => 'Ana Jefa']);
        $this->actingAs($this->admin);
    }

    private function lista(string $url, string $variable, string $campo = 'nombre'): array
    {
        return $this->get($url)->assertOk()->viewData($variable)->pluck($campo)->all();
    }

    public function test_las_zonas_se_filtran_por_nombre_lugar_jefe_y_avance(): void
    {
        $sinEmpezar = $this->zonaDe($this->cliente, null, 'Alfa');
        $enCurso    = $this->zonaDe($this->cliente, $this->jefe, 'Beta');
        $this->fitCon($enCurso, 2.0, 'borrador');
        $hecha = $this->zonaDe($this->cliente, $this->jefe, 'Gama');
        foreach (Registro::matrices() as $matriz) {
            $matriz['modelo']::forceCreate(['zona_id' => $hecha->id, 'user_id' => $this->jefe->id, 'estado' => 'confirmado']);
        }

        // Diagnóstico entero y Producto sin tocar: en curso.
        $this->assertSame(['Beta', 'Gama'], $this->lista('/admin/zonas?avance=en_curso', 'zonas'));

        foreach (array_keys(Catalogo::ENTRADAS) as $clave) {
            EvaluacionProducto::create(['zona_id' => $hecha->id, 'user_id' => $this->jefe->id, 'matriz' => $clave, 'estado' => 'confirmado']);
        }

        $this->assertSame(['Alfa'], $this->lista('/admin/zonas?avance=sin_empezar', 'zonas'));
        $this->assertSame(['Beta'], $this->lista('/admin/zonas?avance=en_curso', 'zonas'));
        $this->assertSame(['Gama'], $this->lista('/admin/zonas?avance=terminada', 'zonas'));
        $this->assertSame(['Alfa'], $this->lista('/admin/zonas?jefe=sin', 'zonas'));
        $this->assertSame(['Beta', 'Gama'], $this->lista("/admin/zonas?jefe={$this->jefe->id}", 'zonas'));
        $this->assertSame(['Beta'], $this->lista("/admin/zonas?lugar={$enCurso->lugar_id}", 'zonas'));
        $this->assertSame(['Alfa'], $this->lista('/admin/zonas?buscar=ALF', 'zonas'));
        $this->assertSame([], $this->lista("/admin/zonas?jefe=sin&lugar={$enCurso->lugar_id}", 'zonas'));

        $this->assertSame(['total' => 3, 'sin_jefe' => 1, 'sin_empezar' => 1, 'en_curso' => 1, 'terminada' => 1],
            $this->get('/admin/zonas?buscar=nada')->assertSee('No hay zonas que coincidan')->viewData('cifras'));
        $this->assertNotNull($sinEmpezar);
    }

    public function test_los_usuarios_se_filtran_por_zona_y_el_admin_no_cuenta_como_sin_zona(): void
    {
        $luis = $this->persona(User::ROL_EQUIPO, $this->cliente, ['name' => 'Luis Campo']);
        $this->persona(User::ROL_EQUIPO, $this->cliente, ['name' => 'Suelta']);
        $zona = $this->zonaDe($this->cliente, $this->jefe, 'Beta');
        $zona->equipo()->attach($luis->id);

        $this->assertSame(['Suelta'], $this->lista('/admin/users?zona=sin', 'users', 'name'));
        $this->assertSame(['Ana Jefa', 'Luis Campo'], $this->lista("/admin/users?zona={$zona->id}", 'users', 'name'));
        $this->assertSame(['Luis Campo'], $this->lista("/admin/users?zona={$zona->id}&rol=" . User::ROL_EQUIPO, 'users', 'name'));
        $this->assertSame(['total' => 4, 'jefes' => 1, 'equipo' => 2, 'sin_zona' => 1], $this->get('/admin/users')->viewData('cifras'));
        $this->get('/admin/users?buscar=nadie')->assertSee('No hay usuarios que coincidan');
    }

    public function test_limpiar_sale_solo_con_un_filtro_puesto_y_el_filtro_queda_marcado(): void
    {
        // Sin jefe: es la que la invitación de Usuarios ofrece en su propia lista.
        $zona = $this->zonaDe($this->cliente, null, 'Beta');
        $zona->equipo()->attach($this->persona(User::ROL_EQUIPO, $this->cliente)->id);

        foreach (['users' => "zona={$zona->id}", 'zonas' => "lugar={$zona->lugar_id}", 'lugares' => 'uso=sin'] as $lista => $filtro) {
            $this->get("/admin/{$lista}")->assertOk()->assertDontSee('Limpiar');
            [, $valor] = explode('=', $filtro);
            $this->assertMatchesRegularExpression("/<option value=\"{$valor}\"\s+selected/", $this->get("/admin/{$lista}?{$filtro}")->assertSee('Limpiar')->getContent());
        }
    }

    public function test_los_lugares_se_filtran_por_provincia_y_por_uso(): void
    {
        $this->zonaDe($this->cliente, null, 'Beta');
        [, $otra] = DB::table('provincias')->orderBy('id')->limit(2)->pluck('id')->all();
        Lugar::forceCreate(['organizacion_id' => $this->cliente->id, 'nombre' => 'Libre', 'provincia_id' => $otra]);

        $this->assertSame(['Libre'], $this->lista('/admin/lugares?uso=sin', 'lugares'));
        $this->assertSame(['Libre'], $this->lista("/admin/lugares?provincia={$otra}", 'lugares'));
        $r = $this->get('/admin/lugares');
        $this->assertSame(['total' => 2, 'sin_uso' => 1], $r->viewData('cifras'));
        // Solo las provincias donde tiene algo: no las veinticuatro.
        $this->assertCount(2, $r->viewData('provincias'));
    }

    public function test_sin_nada_creado_cada_lista_dice_el_siguiente_paso(): void
    {
        $this->get('/admin/lugares')->assertSee('Todavía no hay lugares')->assertDontSee('name="buscar"', false);
        $this->get('/admin/zonas')->assertSee('Empieza por crear uno')->assertSee(route('admin.lugares.create'))->assertDontSee('name="buscar"', false);

        $this->lugarDe($this->cliente);
        $this->get('/admin/zonas')->assertSee('Todavía no hay zonas')->assertSee('Crear la primera');
    }

    public function test_un_filtro_sin_sentido_se_ignora(): void
    {
        $this->zonaDe($this->cliente, $this->jefe, 'Beta');

        foreach (['zonas?buscar[]=x', 'zonas?lugar=abc', 'zonas?jefe=1;2', 'zonas?avance=otro', 'users?buscar[]=x', 'users?rol=abc',
            'users?zona[]=1', 'users?rol=99999999999999999999', 'lugares?provincia=abc', 'lugares?buscar[]=x', 'lugares?uso[]=sin'] as $url) {
            $lista = explode('?', $url)[0];
            $this->assertNotEmpty($this->get("/admin/{$url}")->assertOk()->viewData($lista), $url);
        }
        $this->actingAs($this->persona(User::ROL_SUPERADMIN))->get('/plataforma/clientes?buscar[]=x')->assertOk();
    }

    public function test_los_filtros_no_dejan_ver_lo_de_otro_cliente(): void
    {
        $otro = $this->cliente('Otro GAD');
        $suJefe = $this->persona(User::ROL_JEFE, $otro, ['name' => 'Jefa Ajena']);
        $suya = $this->zonaDe($otro, $suJefe, 'Zona Ajena');
        $this->zonaDe($this->cliente, $this->jefe, 'Beta');

        foreach (["zonas?lugar={$suya->lugar_id}", "zonas?jefe={$suJefe->id}", "users?zona={$suya->id}", 'users', 'lugares', 'zonas'] as $url) {
            $this->get("/admin/{$url}")->assertOk()->assertDontSee('Ajena');
        }
        $this->assertSame(1, $this->get('/admin/zonas')->viewData('cifras')['total']);
    }

    public function test_al_pasar_de_pagina_se_conserva_el_filtro_y_ninguna_zona_se_repite(): void
    {
        foreach (range(1, 12) as $i) {
            Zona::forceCreate(['organizacion_id' => $this->cliente->id, 'nombre' => 'Igual', 'lugar_id' => $this->lugarId ??= $this->lugarDe($this->cliente)->id]);
        }

        $una = $this->lista('/admin/zonas?jefe=sin', 'zonas', 'id');
        $dos = $this->lista('/admin/zonas?jefe=sin&page=2', 'zonas', 'id');
        $this->assertCount(12, array_unique([...$una, ...$dos]));
        $this->get('/admin/zonas?jefe=sin')->assertSee('jefe=sin&amp;page=2', false);
    }

    private ?int $lugarId = null;
}
