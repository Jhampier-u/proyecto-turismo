<?php

namespace Tests\Feature;

use App\Models\Inventario;
use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\FichaZona;
use App\Servicios\GraficosFicha;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class FichaZonaTest extends TestCase
{
    use RefreshDatabase;
    use CreaEvaluacionesValidadas;

    private User $jefe;
    private User $equipo;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);

        $this->jefe   = User::factory()->create(['role_id' => Role::where('nombre', 'jefe_zona')->value('id')]);
        $this->equipo = User::factory()->create(['role_id' => Role::where('nombre', 'equipo')->value('id')]);
        $this->zona   = Zona::create([
            'lugar_id' => DB::table('lugares')->value('id'),
            'jefe_user_id' => $this->jefe->id,
            'nombre' => 'Zona El Cajas - Sector Test',
        ]);
        $this->zona->equipo()->attach($this->equipo->id);
    }

    private function html(): string
    {
        return view('operativo.zona.ficha-pdf', FichaZona::datos($this->zona->fresh()))->render();
    }

    /** Todas las matrices validadas, con valores que no rozan ningún hueco. */
    private function validarTodo(): void
    {
        $this->fitCon($this->zona, 1.975);
        $this->fetCon($this->zona, 1.5);
        $this->potencialidadCon($this->zona, 1.4, 0.6);
        $this->paisajeCon($this->zona, 2.71);
        $this->valoracionCon($this->zona, 1.0, 1.0);
        $this->percepcionCon($this->zona, 0.72);
        $this->irritacionCon($this->zona, 4.83, 4.5);
        $this->concentracionCon($this->zona, 1);
        $this->involucradosCon($this->zona, [['Junta parroquial', true, true, true], ['Guías', false, true, false]]);
        $this->frecuentacionCon($this->zona, 120.0, [30.0, 12.5]);
    }

    public function test_los_tres_roles_descargan_el_pdf_de_su_zona(): void
    {
        $this->paisajeCon($this->zona, 2.71);
        $admin = User::factory()->create(['role_id' => Role::where('nombre', 'admin')->value('id')]);

        foreach ([$this->jefe, $this->equipo, $admin] as $usuario) {
            $respuesta = $this->actingAs($usuario)->get(route('operativo.zona.ficha', $this->zona->id));

            $respuesta->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $respuesta->getContent());
            $this->assertStringContainsString(
                'ficha-zona-el-cajas-sector-test.pdf',
                $respuesta->headers->get('content-disposition')
            );
        }
    }

    public function test_el_pdf_lleva_dejavu_y_solo_el_subconjunto_usado(): void
    {
        // Sin font-family en la plantilla dompdf cae en Times (WinAnsi), que
        // no tiene «—» ni «·»: pasó en esta rama y solo lo vio este test.
        // El prefijo XXXXXX+ es el del subconjunto.
        $pdf = $this->actingAs($this->jefe)->get(route('operativo.zona.ficha', $this->zona->id))->getContent();

        $this->assertMatchesRegularExpression('#/BaseFont\s*/[A-Z]{6}\+DejaVuSans#', $pdf);
        $this->assertStringNotContainsString('/Times-', $pdf);
        $this->assertStringNotContainsString('/Helvetica', $pdf);
    }

    public function test_una_zona_ajena_da_403(): void
    {
        $otro = User::factory()->create(['role_id' => Role::where('nombre', 'jefe_zona')->value('id')]);

        $this->actingAs($otro)->get(route('operativo.zona.ficha', $this->zona->id))->assertForbidden();
    }

    public function test_la_portada_lleva_la_zona_y_el_diagnostico(): void
    {
        $this->fitCon($this->zona, 1.975);
        $this->fetCon($this->zona, 1.5);
        $this->valoracionCon($this->zona, 1.0, 1.0);

        // Nombres con apóstrofo a propósito: Blade los escapa (O&#039;Connor),
        // y comparar con el nombre en crudo fallaba cuando la factoría sacaba
        // uno así al azar.
        $this->jefe->update(['name' => "Jefa O'Connor"]);
        $this->equipo->update(['name' => "Ana D'Amico"]);

        $html = $this->html();

        $this->assertStringContainsString('Zona El Cajas - Sector Test', $html);
        $this->assertStringContainsString(e($this->jefe->name), $html);
        $this->assertStringContainsString(e($this->equipo->name), $html);
        $this->assertStringContainsString('Mediana Vocación Turística', $html);
        $this->assertStringContainsString('Territorio a Priorizar para el Turismo IV', $html);
    }

    public function test_cada_matriz_validada_tiene_su_seccion_y_las_demas_van_a_pendientes(): void
    {
        $this->paisajeCon($this->zona, 2.71);
        $this->irritacionCon($this->zona, 4.83, 4.5);

        $html = $this->html();

        $this->assertStringContainsString('<h2>Paisaje</h2>', $html);
        $this->assertStringContainsString('<h2>Irritación turística</h2>', $html);
        $this->assertStringNotContainsString('<h2>Percepción de la localidad</h2>', $html);

        $this->assertStringContainsString('Pendientes', $html);
        $this->assertStringContainsString('Percepción de la localidad', $html);
    }

    public function test_un_borrador_no_tiene_seccion(): void
    {
        $this->paisajeCon($this->zona, 2.71, 'borrador');

        $this->assertStringNotContainsString('<h2>Paisaje</h2>', $this->html());
    }

    public function test_los_graficos_van_como_data_uri_y_solo_si_hay_dato(): void
    {
        $this->fitCon($this->zona, 2.0);
        $this->fetCon($this->zona, 2.0);

        $html = $this->html();

        // Medidor del VTT sí; planos de Potencialidad y Valoración no (no hay).
        $this->assertSame(1, substr_count($html, 'data:image/svg+xml;base64,'));
    }

    public function test_el_medidor_del_vtt_marca_el_valor_calculado_de_fit_y_fet(): void
    {
        $this->fitCon($this->zona, 2.0);
        $this->fetCon($this->zona, 2.0);

        $svg = $this->svgDe(FichaZona::datos($this->zona->fresh())['graficos']['vtt']['uri']);

        // VTT = 2.0 · 0.6 + 2.0 · 0.4 = 2.0; sobre 300 px de 0 a 3, x = 200.
        $this->assertStringContainsString('<line x1="200.0"', $svg);
    }

    public function test_cada_plano_lleva_los_colores_de_su_matriz(): void
    {
        $this->potencialidadCon($this->zona, 1.0, 1.0);
        $this->valoracionCon($this->zona, 1.0, 1.0);

        $graficos = FichaZona::datos($this->zona->fresh())['graficos'];

        // Arriba-izquierda: azul en Potencialidad (exógeno), amarillo en Valoración.
        $arribaIzquierda = '<rect x="0.0" y="0.0" width="100.0" height="100.0" fill="%s"/>';
        $this->assertStringContainsString(
            sprintf($arribaIzquierda, GraficosFicha::COLORES_POTENCIALIDAD['arriba_izquierda']),
            $this->svgDe($graficos['potencialidad']['uri'])
        );
        $this->assertStringContainsString(
            sprintf($arribaIzquierda, GraficosFicha::COLORES_VALORACION['arriba_izquierda']),
            $this->svgDe($graficos['valoracion_territorial']['uri'])
        );
    }

    public function test_cada_plano_lleva_su_leyenda_con_el_cuadrante_de_la_zona_en_negrita(): void
    {
        $this->potencialidadCon($this->zona, 1.4, 0.6);
        $this->valoracionCon($this->zona, 0.6, 1.4);

        $graficos = FichaZona::datos($this->zona->fresh())['graficos'];

        // Cada esquina con su nombre del instrumento y el color de su plano.
        $p = $graficos['potencialidad']['leyenda'];
        $this->assertSame('Potencial Exógeno — Oferta Limitada', $p['arriba_izquierda']['nombre']);
        $this->assertSame('Alto Potencial Turístico', $p['arriba_derecha']['nombre']);
        $this->assertSame('Bajo Potencial Turístico', $p['abajo_izquierda']['nombre']);
        $this->assertSame('Potencial Endógeno — Demanda Limitada', $p['abajo_derecha']['nombre']);
        $this->assertSame(GraficosFicha::COLORES_POTENCIALIDAD['abajo_derecha'], $p['abajo_derecha']['color']);
        $this->assertTrue($p['abajo_derecha']['actual']);
        $this->assertFalse($p['arriba_derecha']['actual']);

        $v = $graficos['valoracion_territorial']['leyenda'];
        $this->assertSame('Territorio con Limitación II', $v['arriba_izquierda']['nombre']);
        $this->assertSame('Territorio a Priorizar para el Turismo IV', $v['arriba_derecha']['nombre']);
        $this->assertSame('Territorio No Apto para el Turismo', $v['abajo_izquierda']['nombre']);
        $this->assertSame('Territorio con Limitación III', $v['abajo_derecha']['nombre']);
        $this->assertSame(GraficosFicha::COLORES_VALORACION['arriba_izquierda'], $v['arriba_izquierda']['color']);
        $this->assertTrue($v['arriba_izquierda']['actual']);

        $html = $this->html();
        $this->assertStringContainsString('Horizontal: FN · Vertical: FX · corte en 1.00', $html);
        $this->assertStringContainsString('Horizontal: CT · Vertical: UC · corte en 1.00', $html);
        $this->assertStringContainsString('<strong>Potencial Endógeno — Demanda Limitada</strong>', $html);
        $this->assertStringContainsString('<strong>Territorio con Limitación II</strong>', $html);
    }

    public function test_el_medidor_lleva_sus_tres_franjas_con_los_umbrales_de_la_vocacion(): void
    {
        $this->fitCon($this->zona, 2.0);
        $this->fetCon($this->zona, 2.0);

        $html = $this->html();

        $this->assertStringContainsString('Baja &lt; 1.10', $html);
        $this->assertStringContainsString('Mediana 1.10–2.09', $html);
        $this->assertStringContainsString('Alta ≥ 2.10', $html);
    }

    public function test_las_tablas_repiten_su_cabecera_al_partirse(): void
    {
        $this->paisajeCon($this->zona, 2.71);

        // dompdf repite <thead> en cada página: una tabla partida conserva columnas.
        $this->assertMatchesRegularExpression('#<thead>\s*<tr><th>Categoría</th>#', $this->html());
    }

    public function test_la_fecha_de_la_ficha_va_en_hora_de_ecuador(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-17 02:35:00', 'UTC'));

        try {
            $this->assertStringContainsString('Ficha generada el 16/12/2026 21:35', $this->html());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_una_matriz_validada_con_columnas_vacias_pinta_guiones(): void
    {
        // fitCon solo escribe el total: las medias y aportes por bloque quedan null.
        $this->fitCon($this->zona, 2.0);
        $this->paisajeCon($this->zona, 2.71);

        $secciones = collect(FichaZona::datos($this->zona->fresh())['secciones'])->keyBy('clave');

        $this->assertSame(['Recursos Turísticos Territoriales', '30 %', '—', '—'], $secciones['fit']['filas'][0]);
        // Un promedio de categoría null no se lee como «Bajo».
        $this->assertSame('—', $secciones['paisaje']['filas'][0][3]);
    }

    public function test_con_todo_validado_cada_seccion_sale_con_su_tabla(): void
    {
        $this->validarTodo();

        $datos     = FichaZona::datos($this->zona->fresh());
        $secciones = collect($datos['secciones'])->keyBy('clave');

        $this->assertSame([], $datos['pendientes']);
        $this->assertCount(11, $secciones);

        // Concentración: cada conteo a 1 da Sia = nº de subcategorías del sector.
        $this->assertSame(['Alojamiento (AL)', '9', '33.33'], array_slice($secciones['concentracion']['filas'][2], 0, 3));
        // Involucrados: grados y tipo de Mitchell por actor.
        $this->assertSame('Definitivo', $secciones['involucrados']['filas'][0][4]);
        // Frecuentación: ÍETP de cada sitio y el ÍEFT al final.
        $this->assertSame(['Sitio 1', '30.00', '0.2500'], $secciones['frecuentacion']['filas'][0]);
        $this->assertSame('0.3542', $secciones['frecuentacion']['filas'][2][2]);

        $this->actingAs($this->jefe)->get(route('operativo.zona.ficha', $this->zona->id))->assertOk();
    }

    public function test_el_inventario_va_en_una_tabla(): void
    {
        $categoria = DB::table('categorias_recurso')->whereNotNull('parent_id')->first();
        $padre     = DB::table('categorias_recurso')->where('id', $categoria->parent_id)->value('nombre');

        Inventario::create([
            'zona_id'             => $this->zona->id,
            'categoria_id'        => $categoria->id,
            'creado_por_user_id'  => $this->jefe->id,
            'nombre_recurso'      => 'Laguna Toreadora',
            'estado_conservacion' => 'Bueno',
        ]);

        $html = $this->html();

        $this->assertStringContainsString('Laguna Toreadora', $html);
        $this->assertStringContainsString(e($padre) . ' · ' . e($categoria->nombre), $html);
    }

    public function test_un_recurso_de_categoria_raiz_lleva_solo_su_nombre(): void
    {
        $raiz = DB::table('categorias_recurso')->whereNull('parent_id')->first();

        Inventario::create([
            'zona_id'            => $this->zona->id,
            'categoria_id'       => $raiz->id,
            'creado_por_user_id' => $this->jefe->id,
            'nombre_recurso'     => 'Mirador del Cajas',
        ]);

        $this->assertMatchesRegularExpression('#<td>\s*' . preg_quote(e($raiz->nombre), '#') . '</td>#', $this->html());
    }

    public function test_una_frecuentacion_validada_con_un_sitio_incompleto_queda_pendiente(): void
    {
        $this->frecuentacionCon($this->zona, 120.0, [30.0]);
        \App\Models\SitioFrecuentacion::create(['zona_id' => $this->zona->id, 'nombre' => 'Sin DET', 'orden' => 2, 'det' => null]);

        $datos = FichaZona::datos($this->zona->fresh());

        $this->assertContains('Frecuentación turística', $datos['pendientes']);
        $this->assertNotContains('frecuentacion', array_column($datos['secciones'], 'clave'));
    }

    public function test_una_zona_sin_jefe_lo_dice(): void
    {
        $this->zona->update(['jefe_user_id' => null]);

        $this->assertStringContainsString('Sin asignar', $this->html());
    }

    public function test_la_tabla_del_vtt_toma_los_pesos_del_modelo(): void
    {
        $this->fitCon($this->zona, 2.0);
        $this->fetCon($this->zona, 2.0);

        $vtt = collect(FichaZona::datos($this->zona->fresh())['secciones'])->firstWhere('clave', 'vtt');

        $this->assertSame(round(\App\Models\VocacionTuristicaTerritorio::PESO_FIT * 100) . ' %', $vtt['filas'][0][1]);
        $this->assertSame(round(\App\Models\VocacionTuristicaTerritorio::PESO_FET * 100) . ' %', $vtt['filas'][1][1]);
    }

    private function svgDe(string $dataUri): string
    {
        return base64_decode(substr($dataUri, strlen('data:image/svg+xml;base64,')));
    }
}
