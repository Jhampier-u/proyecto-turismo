<?php

namespace Tests\Feature;

use App\Models\EvaluacionProducto;
use App\Models\Organizacion;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\Comparacion;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaClientes;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class ComparacionTest extends TestCase
{
    use CreaClientes, CreaEvaluacionesValidadas, RefreshDatabase;

    private Organizacion $cliente;
    private User $jefe;
    private Zona $cajas;
    private Zona $giron;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->cliente = $this->cliente('GAD de Cuenca');
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente);
        $this->cajas   = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
        $this->giron   = $this->zonaDe($this->cliente, $this->jefe, 'Girón');
    }

    private function comparar(Zona ...$zonas)
    {
        return $this->get(route('operativo.comparar', ['zonas' => array_map(fn (Zona $z) => (string) $z->id, $zonas)]))->assertOk();
    }

    /** @return list<string> */
    private function comparadas($respuesta): array
    {
        return $respuesta->viewData('elegidas')->pluck('nombre')->all();
    }

    public function test_cada_resultado_validado_sale_en_la_columna_de_su_zona(): void
    {
        $this->paisajeCon($this->cajas, 2.71);
        $this->paisajeCon($this->giron, 4.5);
        $this->fitCon($this->cajas, 2.0);
        $this->percepcionCon($this->giron, 0.9, 'borrador');

        $r = $this->actingAs($this->jefe)->get('/comparar')->assertOk();

        $filas = collect($r->viewData('grupos')['Diagnóstico']['filas'])->keyBy('nombre');
        $this->assertSame('2.71 / 5', $filas['Paisaje']['veredictos'][$this->cajas->id]->cifra);
        $this->assertSame('4.50 / 5', $filas['Paisaje']['veredictos'][$this->giron->id]->cifra);
        $this->assertNull($filas->first(fn ($f) => str_contains($f['nombre'], 'FIT'))['veredictos'][$this->giron->id]);

        // Lo que está en borrador no es un resultado, y no gasta una fila.
        $r->assertDontSee('90.0 %')->assertSee('sin validar en ninguna')->assertSee('Sin validar');
        $this->assertCount(2, $filas);
    }

    public function test_las_barras_dicen_lo_mismo_que_la_tabla(): void
    {
        $this->paisajeCon($this->cajas, 2.5);
        $this->paisajeCon($this->giron, 5.0);
        $this->irritacionCon($this->cajas, 2.0, 8.0);
        $this->irritacionCon($this->giron, 3.0, 1.0);
        $this->percepcionCon($this->cajas, 0.683);

        $graficos = collect(Comparacion::de(Zona::orderBy('nombre')->get(), $this->jefe)['graficos'])->keyBy('titulo');

        $this->assertSame([0.5, 1.0], array_column($graficos['Paisaje']['barras'], 'proporcion'));
        // Irritación: cuenta la peor de las dos, como en su veredicto.
        $this->assertSame([0.8, 0.3], array_column($graficos['Irritación turística']['barras'], 'proporcion'));
        // Percepción solo la tiene una: no hay nada que comparar.
        $this->assertCount(2, $graficos);
    }

    public function test_en_producto_se_cuentan_los_evaluados_donde_hay_varios(): void
    {
        foreach (['Uno' => 'confirmado', 'Dos' => 'confirmado', 'Tres' => 'borrador'] as $nombre => $estado) {
            EvaluacionProducto::create(['zona_id' => $this->cajas->id, 'user_id' => $this->jefe->id, 'matriz' => 'food', 'nombre' => $nombre, 'estado' => $estado]);
        }

        $filas = $this->actingAs($this->jefe)->get('/comparar')->viewData('grupos')['Producto']['filas'];

        $this->assertCount(1, $filas);
        $this->assertSame('2 establecimientos', $filas[0]['veredictos'][$this->cajas->id]->cifra);
        $this->assertNull($filas[0]['veredictos'][$this->giron->id]);
    }

    public function test_cada_quien_compara_solo_sus_zonas(): void
    {
        $otroJefe = $this->persona(User::ROL_JEFE, $this->cliente);
        $ajena    = $this->zonaDe($this->cliente, $otroJefe, 'Ajena');
        $de_otro  = $this->zonaDe($this->cliente('Otro GAD'), null, 'De otro cliente');
        $equipo   = $this->persona(User::ROL_EQUIPO, $this->cliente);
        $this->giron->equipo()->attach($equipo->id);
        $ajena->equipo()->attach($equipo->id);

        $this->actingAs($this->jefe);
        $this->assertSame(['El Cajas', 'Girón'], $this->comparadas($this->comparar($this->cajas, $this->giron, $ajena, $de_otro)->assertDontSee('Ajena')));
        $this->actingAs($equipo);
        $this->assertSame(['Ajena', 'Girón'], $this->comparadas($this->comparar($this->cajas, $this->giron, $ajena, $de_otro)->assertDontSee('El Cajas')));
        $this->actingAs($this->persona(User::ROL_ADMIN, $this->cliente));
        $this->assertSame(['Ajena', 'El Cajas', 'Girón'], $this->comparadas($this->comparar($this->cajas, $this->giron, $ajena, $de_otro)->assertDontSee('De otro cliente')));

        $this->actingAs($this->persona(User::ROL_SUPERADMIN))->get('/comparar')->assertForbidden();
        $this->get('/comparar.xlsx')->assertForbidden();
    }

    public function test_de_entrada_salen_las_que_tienen_mas_validado_y_nunca_mas_de_seis(): void
    {
        $zonas = collect(range(1, 7))->map(fn (int $i) => $this->zonaDe($this->cliente, $this->jefe, "Z{$i}"));
        $this->fitCon($zonas[6], 2.0);

        $this->actingAs($this->jefe);
        $this->assertContains('Z7', $this->comparadas($this->get('/comparar')));
        $this->assertCount(4, $this->comparadas($this->get('/comparar')));
        $this->assertCount(6, $this->comparadas($this->comparar(...$zonas)));
    }

    public function test_con_menos_de_dos_pide_elegir_y_no_hay_excel(): void
    {
        $this->actingAs($this->jefe);
        $this->comparar($this->cajas)->assertSee('Elige al menos dos zonas')->assertDontSee('Descargar Excel');
        $this->get('/comparar?zonas=no')->assertOk()->assertSee('Elige al menos dos zonas');
        $this->get('/comparar?zonas[0][x]=1')->assertOk();
        $this->get("/comparar.xlsx?zonas[]={$this->cajas->id}")->assertRedirect(route('operativo.comparar'));

        $sola = $this->persona(User::ROL_JEFE, $this->cliente);
        $this->zonaDe($this->cliente, $sola, 'Sola');
        $this->actingAs($sola)->get('/comparar')->assertOk()->assertSee('Hacen falta al menos dos zonas');
    }

    public function test_el_boton_sale_solo_a_quien_tiene_con_que_comparar(): void
    {
        $this->actingAs($this->jefe)->get('/mis-zonas')->assertSee(route('operativo.comparar'));
        $sola = $this->persona(User::ROL_JEFE, $this->cliente);
        $this->zonaDe($this->cliente, $sola, 'Sola');
        $this->actingAs($sola)->get('/mis-zonas')->assertDontSee(route('operativo.comparar'));
    }
}
