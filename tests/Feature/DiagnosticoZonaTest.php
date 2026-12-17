<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class DiagnosticoZonaTest extends TestCase
{
    use RefreshDatabase;
    use CreaEvaluacionesValidadas;

    private User $jefe;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);

        $this->jefe = User::factory()->create(['role_id' => Role::where('nombre', 'jefe_zona')->value('id')]);
        $this->zona = Zona::create([
            'lugar_id' => DB::table('lugares')->value('id'),
            'jefe_user_id' => $this->jefe->id,
            'nombre' => 'Zona Diagnostico',
        ]);
    }

    private function pagina()
    {
        return $this->actingAs($this->jefe)->get(route('operativo.zona.panel', $this->zona->id))->assertOk();
    }

    public function test_sin_ningun_veredicto_no_hay_tarjeta(): void
    {
        $this->fitCon($this->zona, 2.0, 'borrador');

        $this->pagina()->assertDontSee('Diagnóstico de la zona');
    }

    public function test_con_un_veredicto_aparece_la_tarjeta_y_lo_demas_queda_pendiente(): void
    {
        $this->paisajeCon($this->zona, 2.71);

        $this->pagina()
            ->assertSee('Diagnóstico de la zona')
            ->assertSee('2.71 / 5')
            ->assertSee('Neutro')
            ->assertSee('pendiente')
            ->assertSee('Descargar ficha (PDF)')
            ->assertSee(route('operativo.zona.ficha', $this->zona->id), false);
    }

    public function test_la_vocacion_va_en_la_tarjeta_y_en_su_fila(): void
    {
        $this->fitCon($this->zona, 1.975);
        $this->fetCon($this->zona, 1.5);

        $html = $this->pagina()->getContent();

        // Una vez en la tarjeta, otra en la fila «Vocación del territorio».
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'Mediana Vocación Turística'));
        // FIT y FET llevan su media en su propia fila.
        $this->assertStringContainsString('1.98 / 3', $html);
        $this->assertStringContainsString('1.50 / 3', $html);
    }

    public function test_un_borrador_no_lleva_etiqueta_en_su_fila(): void
    {
        $this->paisajeCon($this->zona, 4.5, 'borrador');

        $this->pagina()->assertDontSee('Eficiente');
    }
}
