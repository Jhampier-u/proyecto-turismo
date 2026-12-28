<?php

namespace Tests\Feature;

use App\Models\Involucrado;
use App\Models\Lugar;
use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;
    use CreaEvaluacionesValidadas;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SystemSeeder::class);

        $this->admin = User::factory()->create([
            'role_id' => Role::where('nombre', 'admin')->value('id'),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_el_panel_cuenta_usuarios_por_rol(): void
    {
        User::factory()->count(2)->create([
            'role_id' => Role::where('nombre', 'jefe_zona')->value('id'),
        ]);
        User::factory()->count(3)->create([
            'role_id' => Role::where('nombre', 'equipo')->value('id'),
        ]);

        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('2 jefes de zona')
            ->assertSee('3 en equipos');
    }

    private function usuario(string $rol, array $datos = []): User
    {
        return User::factory()->create($datos + [
            'role_id' => Role::where('nombre', $rol)->value('id'),
        ]);
    }

    private function zona(string $nombre, ?User $jefe = null): Zona
    {
        return Zona::create([
            'lugar_id'     => DB::table('lugares')->value('id'),
            'jefe_user_id' => $jefe?->id,
            'nombre'       => $nombre,
        ]);
    }

    private function panel(string $ruta = '/admin/dashboard'): \DOMXPath
    {
        $html = $this->actingAs($this->admin)->get($ruta)->assertOk()->getContent();

        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);

        return new \DOMXPath($dom);
    }

    /** El texto de un nodo tal como se lee: sin las sangrías de Blade. */
    private function texto(\DOMXPath $xpath, string $consulta): string
    {
        $nodos = $xpath->query($consulta);
        $this->assertSame(1, $nodos->length, "Se esperaba un solo nodo para {$consulta}");

        return trim(preg_replace('/\s+/u', ' ', $nodos->item(0)->textContent));
    }

    /**
     * Una zona sin jefe queda bloqueada en borrador sin explicación: solo el
     * rol jefe_zona puede validar.
     */
    public function test_el_panel_avisa_de_las_zonas_sin_jefe(): void
    {
        $conJefe = $this->zona('Con jefe', $this->usuario('jefe_zona'));
        $sinJefe = $this->zona('Sin jefe');

        $x = $this->panel();

        $this->assertSame(1, $x->query('//*[@data-aviso]')->length);
        $this->assertSame(1, $x->query('//*[@data-aviso="sin_jefe"]')->length);

        $enlace = $x->query('//*[@data-aviso="sin_jefe"]//a')->item(0);
        $this->assertSame(route('operativo.zona.panel', $sinJefe), $enlace->getAttribute('href'));
        $this->assertSame('Sin jefe', trim($enlace->textContent));
        $this->assertSame(
            0,
            $x->query('//*[@data-aviso]//a[@href="' . route('operativo.zona.panel', $conJefe) . '"]')->length
        );
    }

    public function test_sin_zonas_huerfanas_no_sale_el_aviso(): void
    {
        $zona = $this->zona('Al día', $this->usuario('jefe_zona'));

        $x = $this->panel();

        $this->assertSame(1, $x->query('//tr[@data-zona="' . $zona->id . '"]')->length);
        $this->assertSame(0, $x->query('//*[@data-aviso]')->length);
        $this->assertSame('Todo al día.', $this->texto($x, '//section[h3="Necesita atención"]//p'));
    }

    public function test_las_cifras_de_uno_van_en_singular(): void
    {
        // Solo el admin: un usuario. El lugar, el único que siembra el sistema.
        $this->assertSame(1, Lugar::count());

        $this->assertStringStartsWith('1 usuario (', $this->texto($this->panel(), '//*[@data-cifras]'));

        $this->zona('Única', $this->usuario('jefe_zona'));

        $this->assertSame(
            '2 usuarios (1 jefe de zona · 0 en equipos) 1 lugar 1 zona',
            $this->texto($this->panel(), '//*[@data-cifras]')
        );
    }

    public function test_pasados_ocho_avisos_los_demas_se_pliegan(): void
    {
        foreach (range(1, 9) as $n) {
            $this->zona("Zona {$n}");
        }

        $x = $this->panel();

        $this->assertSame(8, $x->query('//*[@data-aviso][not(ancestor::details)]')->length);
        $this->assertSame(1, $x->query('//details//*[@data-aviso]')->length);
        $this->assertSame('Ver 1 aviso más', $this->texto($x, '//details[.//*[@data-aviso]]/summary'));
    }

    public function test_la_fila_de_una_zona_dice_como_va(): void
    {
        Carbon::setTestNow('2026-06-12 12:00:00');
        $zona = $this->zona('Zona con trabajo', $this->usuario('jefe_zona', ['name' => 'Marta Jefa']));
        $this->fitCon($zona, 2.5);
        $this->fetCon($zona, 2.0);
        $this->paisajeCon($zona, 3.0, 'borrador');
        Carbon::setTestNow('2026-06-15 12:00:00');

        $x    = $this->panel();
        $fila = '//tr[@data-zona="' . $zona->id . '"]';

        $this->assertSame('Zona con trabajo', $this->texto($x, "{$fila}/td[1]"));
        $this->assertSame(
            route('operativo.zona.panel', $zona),
            $x->query("{$fila}/td[1]/a")->item(0)->getAttribute('href')
        );
        $this->assertSame('Marta Jefa', $this->texto($x, "{$fila}/td[2]"));
        $this->assertSame('2 / 10', $this->texto($x, "{$fila}/td[3]"));
        $this->assertSame('1', $this->texto($x, "{$fila}/td[4]"));
        $this->assertSame('hace 3 días Marta Jefa', $this->texto($x, "{$fila}/td[5]"));
        $this->assertSame('2.30 · Alta Vocación Turística', $this->texto($x, "{$fila}/td[6]"));
    }

    public function test_una_zona_sin_nada_lo_dice(): void
    {
        $zona = $this->zona('Vacía', $this->usuario('jefe_zona'));

        $x    = $this->panel();
        $fila = '//tr[@data-zona="' . $zona->id . '"]';

        $this->assertSame('0 / 10', $this->texto($x, "{$fila}/td[3]"));
        $this->assertSame('Sin empezar', $this->texto($x, "{$fila}/td[5]"));
        $this->assertSame('—', $this->texto($x, "{$fila}/td[6]"));
    }

    /** La tabla pagina; los avisos no: uno de la página 2 también avisa. */
    public function test_los_avisos_miran_todas_las_zonas_y_la_tabla_solo_su_pagina(): void
    {
        foreach (range(1, 11) as $n) {
            $this->zona(sprintf('Zona %02d', $n));
        }

        $primera = $this->panel();
        $this->assertSame(10, $primera->query('//tr[@data-zona]')->length);
        $this->assertSame(11, $primera->query('//*[@data-aviso]')->length);

        $segunda = $this->panel('/admin/dashboard?page=2');
        $this->assertSame(1, $segunda->query('//tr[@data-zona]')->length);
        $this->assertSame(11, $segunda->query('//*[@data-aviso]')->length);
    }

    public function test_una_pagina_que_no_existe_no_dice_que_no_haya_zonas(): void
    {
        $this->assertStringContainsString('Todavía no hay zonas.', $this->panel()->document->textContent);

        $this->zona('Única');
        $texto = $this->panel('/admin/dashboard?page=99')->document->textContent;

        $this->assertStringContainsString('Esta página no tiene zonas.', $texto);
        $this->assertStringNotContainsString('Todavía no hay zonas.', $texto);
    }

    public function test_el_panel_no_hace_mas_consultas_con_mas_zonas(): void
    {
        $jefe = $this->usuario('jefe_zona');

        $crear = function (string $nombre) use ($jefe): void {
            // Con sesión, para que cada zona deje también actividad.
            $this->actingAs($jefe);
            $zona = $this->zona($nombre, $jefe);
            $this->fitCon($zona, 2.5);
            $this->fetCon($zona, 2.0);
            $this->paisajeCon($zona, 3.0, 'borrador');
            Involucrado::create(['zona_id' => $zona->id, 'nombre' => 'Actor', 'orden' => 1]);
        };

        $contar = function (int $zonas): int {
            // Un admin recién leído cada vez: el mismo objeto conservaría su
            // rol cargado y la segunda medida saldría con una consulta menos.
            $admin = $this->admin->fresh();

            DB::flushQueryLog();
            DB::enableQueryLog();
            $respuesta = $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
            $total = count(DB::getQueryLog());
            DB::disableQueryLog();

            $this->assertSame($zonas, substr_count($respuesta->getContent(), 'data-zona='));

            return $total;
        };

        $crear('Zona 1');
        // La primera visita del día revisa además las licencias.
        $contar(1);
        $conUna = $contar(1);

        foreach (range(2, 5) as $n) {
            $crear("Zona {$n}");
        }

        $this->assertSame($conUna, $contar(5));
    }

    public function test_el_panel_cuenta_lugares_y_zonas(): void
    {
        // El sistema siembra un solo lugar: con otro se ve el plural.
        Lugar::create(['provincia_id' => DB::table('provincias')->value('id'), 'nombre' => 'Otro lugar']);
        $this->zona('Una');
        $this->zona('Otra');

        $cifras = $this->texto($this->panel(), '//*[@data-cifras]');

        $this->assertStringContainsString('2 lugares', $cifras);
        $this->assertStringContainsString('2 zonas', $cifras);
    }

    public function test_un_usuario_no_admin_no_entra(): void
    {
        $jefe = User::factory()->create([
            'role_id' => Role::where('nombre', 'jefe_zona')->value('id'),
        ]);

        $this->actingAs($jefe)->get('/admin/dashboard')->assertForbidden();
    }
}
