<?php

namespace Tests\Feature;

use App\Matrices\Producto\Catalogo;
use App\Models\EvaluacionProducto;
use App\Models\Organizacion;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\Excel;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaClientes;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;
use ZipArchive;

class ExcelTest extends TestCase
{
    use CreaClientes, CreaEvaluacionesValidadas, RefreshDatabase;

    private Organizacion $cliente;
    private User $jefe;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->cliente = $this->cliente('GAD de Cuenca');
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente, ['name' => 'Ana Jefa']);
        $this->zona    = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
    }

    /** @return array<string, array<string, string|float>> hoja => celda => valor; lanza si algún XML está mal */
    private function leer(string $xlsx): array
    {
        $ruta = tempnam(sys_get_temp_dir(), 'prueba');
        file_put_contents($ruta, $xlsx);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($ruta));

        $hojas = [];
        $i     = 0;
        foreach ((new \SimpleXMLElement($zip->getFromName('xl/workbook.xml')))->sheets->sheet as $hoja) {
            $celdas = [];
            foreach ((new \SimpleXMLElement($zip->getFromName('xl/worksheets/sheet' . ++$i . '.xml')))->sheetData->row as $fila) {
                foreach ($fila->c as $c) {
                    $celdas[(string) $c['r']] = (string) $c['t'] === 'inlineStr' ? (string) $c->is->t : (float) $c->v;
                }
            }
            $hojas[(string) $hoja['name']] = $celdas;
        }
        $zip->close();
        unlink($ruta);

        return $hojas;
    }

    private function descargar(string $url): array
    {
        $r = $this->get($url)->assertOk();
        $this->assertStringContainsString('spreadsheetml', $r->headers->get('Content-Type'));
        $this->assertStringContainsString('.xlsx', $r->headers->get('Content-Disposition'));

        return $this->leer($r->getContent());
    }

    public function test_lleva_el_resumen_una_hoja_por_matriz_validada_y_el_inventario(): void
    {
        $this->paisajeCon($this->zona, 2.71);
        $this->fitCon($this->zona, 2.0, 'borrador');
        $this->involucradosCon($this->zona, [['2026', true, true, true]]);
        DB::table('inventarios')->insert(['zona_id' => $this->zona->id, 'nombre_recurso' => 'Laguna Toreadora',
            'categoria_id' => DB::table('categorias_recurso')->whereNotNull('parent_id')->value('id'), 'creado_por_user_id' => $this->jefe->id]);

        $hojas = $this->actingAs($this->jefe)->descargar(route('operativo.zona.excel', $this->zona->id));

        $this->assertSame('Resumen', array_key_first($hojas));
        $this->assertSame('Inventario', array_key_last($hojas));
        $this->assertCount(4, $hojas);
        $this->assertContains('El Cajas', $hojas['Resumen']);
        $this->assertContains('Ana Jefa', $hojas['Resumen']);
        $this->assertContains('2.71 / 5', $hojas['Resumen']);
        // Doce de Diagnóstico menos el inventario y las dos validadas, y las veinte de Producto.
        $this->assertSame(9 + 20, array_count_values(array_map('strval', $hojas['Resumen']))['Sin validar']);
        $this->assertContains('Laguna Toreadora', $hojas['Inventario']);

        $actores = collect($hojas)->first(fn ($c) => in_array('Tipo de Mitchell', $c, true));
        $this->assertContains('2026', $actores, 'el nombre de un actor no es una cantidad');
    }

    public function test_producto_junta_en_una_hoja_las_evaluaciones_de_una_matriz(): void
    {
        foreach (['Hostería Uno', 'Picantería Dos'] as $nombre) {
            EvaluacionProducto::create(['zona_id' => $this->zona->id, 'user_id' => $this->jefe->id, 'matriz' => 'food', 'nombre' => $nombre,
                'estado' => 'confirmado', 'respuestas' => ProductoTest::completas('food'), 'observaciones' => "Notas de {$nombre}"]);
        }

        $hojas = $this->actingAs($this->jefe)->descargar(route('operativo.zona.excel', $this->zona->id));

        $this->assertSame(['Resumen', 'Alimentación sostenible', 'Inventario'], array_keys($hojas));
        $this->assertContains('Notas de Hostería Uno', $hojas['Alimentación sostenible']);
        $this->assertContains('Notas de Picantería Dos', $hojas['Alimentación sostenible']);
        $this->assertNotEmpty(array_filter($hojas['Alimentación sostenible'], 'is_float'));
    }

    public function test_todas_las_matrices_de_producto_caben_en_un_libro(): void
    {
        foreach (Catalogo::ENTRADAS as $clave => $entrada) {
            EvaluacionProducto::create(['zona_id' => $this->zona->id, 'user_id' => $this->jefe->id, 'matriz' => $clave, 'estado' => 'confirmado',
                'nombre' => $entrada['varias'] ? 'Uno' : '', 'respuestas' => ProductoTest::completas($clave)]);
        }

        $hojas = $this->actingAs($this->jefe)->descargar(route('operativo.zona.excel', $this->zona->id));

        $this->assertCount(1 + count(Catalogo::ENTRADAS) + 1, $hojas);
        // Nada en Diagnóstico, todo en Producto.
        $this->assertSame(11, array_count_values(array_map('strval', $hojas['Resumen']))['Sin validar']);
    }

    public function test_solo_lo_descarga_quien_es_de_la_zona(): void
    {
        $url = route('operativo.zona.excel', $this->zona->id);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->persona(User::ROL_JEFE, $this->cliente))->get($url)->assertForbidden();
        $this->actingAs($this->persona(User::ROL_ADMIN, $this->cliente('Otro')))->get($url)->assertNotFound();
        $this->actingAs($this->persona(User::ROL_ADMIN, $this->cliente))->get($url)->assertOk();
    }

    public function test_la_comparacion_lleva_una_columna_por_zona(): void
    {
        $giron = $this->zonaDe($this->cliente, $this->jefe, 'Girón');
        $this->paisajeCon($this->zona, 2.71);
        $this->paisajeCon($giron, 4.5);

        $c = $this->actingAs($this->jefe)->descargar('/comparar.xlsx')['Comparación'];

        $this->assertSame(['El Cajas', 'Girón'], [$c['C4'], $c['D4']]);
        $this->assertStringStartsWith('2.71 / 5', $c['C5']);
        $this->assertStringStartsWith('4.50 / 5', $c['D5']);
    }

    public function test_un_texto_raro_no_estropea_el_archivo(): void
    {
        $libro = new Excel;
        $libro->hoja('a/b:c*?[d]', [["=1+1 <b> & \"x\" \x07\x00fin", "roto \xC3\x28", "uno\r\ndos", null, '']]);
        $libro->hoja('Un nombre larguísimo que pasa de treinta y uno', [['x']]);
        $libro->hoja('UN NOMBRE larguísimo que pasa de treinta y uno', [['y']]);

        $hojas = $this->leer($libro->contenido());

        $this->assertSame('=1+1 <b> & "x" fin', $hojas['a b c d']['A1']);
        $this->assertSame("uno\ndos", $hojas['a b c d']['C1']);
        $this->assertCount(3, $hojas['a b c d']);
        // Excel no distingue mayúsculas en el nombre de una hoja.
        $this->assertCount(3, array_unique(array_map('mb_strtolower', array_keys($hojas))));
        foreach (array_keys($hojas) as $nombre) {
            $this->assertLessThanOrEqual(31, mb_strlen($nombre));
        }
    }

    public function test_que_es_una_cifra(): void
    {
        $this->assertSame([1.98, 'n2'], Excel::dato('1.98'));
        $this->assertSame([12500.1234, 'n4'], Excel::dato("12\u{00A0}500.1234"));
        $this->assertSame([0.683, 'p1'], Excel::dato('68.3 %'));
        $this->assertSame([-3.0, 'n0'], Excel::dato('-3'));

        foreach (['—', '0987654321', '2.71 / 5', '12 actores', '', '1.', '1e5', '1234567890123456'] as $texto) {
            $this->assertSame($texto, Excel::dato($texto));
        }
    }
}
