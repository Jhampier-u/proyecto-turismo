<?php

namespace Tests\Feature;

use App\Matrices\Fet;
use App\Matrices\Fit;
use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class DescripcionesDeNivelTest extends TestCase
{
    use CreaEvaluacionesValidadas;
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

    /** @return array<string, array{0: class-string, 1: int, 2: string}> */
    public static function matrices(): array
    {
        return [
            'FIT' => [Fit::class, 18, 'operativo.evaluacion_fit.edit'],
            'FET' => [Fet::class, 9, 'operativo.evaluacion_fet.edit'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('matrices')]
    public function test_ningun_criterio_se_queda_sin_texto(string $clase, int $cuantos): void
    {
        $criterios = $clase::todos();
        $this->assertCount($cuantos, $criterios);

        $vistas = [];

        foreach ($criterios as $campo => $criterio) {
            $this->assertSame(
                array_keys($criterio['niveles']),
                array_keys($criterio['descripciones']),
                "{$campo}: los niveles descritos no son los que se pueden marcar."
            );
            $this->assertNotSame('', trim($criterio['fuente']), "{$campo}: sin fuente.");

            foreach ($criterio['descripciones'] as $nivel => $texto) {
                $this->assertNotSame('', trim($texto), "{$campo}, nivel {$nivel}: sin texto.");
                // El «2. » de la hoja no se arrastra: el botón ya lo dice.
                $this->assertDoesNotMatchRegularExpression('/^\d/', $texto);
                $vistas[] = $texto;
            }
        }

        // Caza una frase duplicada al copiar, y nada más: un volcado
        // desplazado deja todas distintas. De eso se ocupan las anclas.
        $this->assertSame($vistas, array_values(array_unique($vistas)));
    }

    /**
     * El nivel 3 del primer y del último criterio, escrito a mano: si el
     * volcado desplaza los textos de un criterio a otro, los extremos cambian.
     *
     * @return array<string, array{0: class-string, 1: string, 2: string}>
     */
    public static function anclas(): array
    {
        return [
            'FIT, primero' => [Fit::class, 'recursos_culturales', 'Presencia de recursos turísticos culturales tangibles e intangibles característicos e identitarios del lugar.'],
            'FIT, último'  => [Fit::class, 'facilidades_sanitarios', 'Presencia de baterías sanitarias públicas en buen estado, mantenimiento adecuado, limpieza evidenciada y abierto al público durante los horarios establecidos.'],
            'FET, primero' => [Fet::class, 'demanda_flujos', 'Presencia de flujos turísticos mayoritariamente internacionales en el lugar.'],
            'FET, último'  => [Fet::class, 'imagen_marketing', 'El territorio cuenta con un plan de marketing turístico contextualizado al territorio.'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('anclas')]
    public function test_cada_texto_sigue_en_su_criterio(string $clase, string $campo, string $texto): void
    {
        $this->assertSame($texto, $clase::todos()[$campo]['descripciones'][3]);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('matrices')]
    public function test_las_cuatro_descripciones_llegan_junto_a_su_boton(string $clase, int $cuantos, string $ruta): void
    {
        $this->afirmarDescripciones($clase, $ruta, $this->jefe);
    }

    public function test_en_solo_lectura_tambien_se_leen(): void
    {
        // Un nivel guardado de verdad, distinto del «sin responder» con el que
        // nace el formulario.
        $this->fitCon($this->zona, 1.5)->update(['recursos_culturales' => 2]);

        $equipo = User::factory()->create([
            'role_id' => Role::where('nombre', 'equipo')->value('id'),
        ]);
        $this->zona->equipo()->attach($equipo->id);

        $xpath = $this->afirmarDescripciones(Fit::class, 'operativo.evaluacion_fit.edit', $equipo);

        // Que de verdad es la versión cerrada: si no, este test repetiría el
        // anterior con otro usuario.
        $this->assertSame(
            1,
            $xpath->query('//*[@data-franja="cerrada"]')->length,
            'La página no se sirvió en solo lectura.'
        );

        // La frase visible sale de `valores`: si el nivel guardado no llega al
        // x-data del bloque, en solo lectura no se lee ninguna.
        $bloque = $xpath->query("//input[@name='recursos_culturales']/ancestor::*[contains(@x-data, 'valores:')]")->item(0);
        $this->assertNotNull($bloque);
        $this->assertStringContainsString('\u0022recursos_culturales\u0022:2,', $bloque->getAttribute('x-data'));

        $radios = $xpath->query("//input[@type='radio' and @aria-describedby]");
        $this->assertSame(18 * 4, $radios->length);
        foreach ($radios as $radio) {
            $this->assertTrue($radio->hasAttribute('disabled'), $radio->getAttribute('name') . ': radio sin disabled.');
        }
    }

    public function test_las_matrices_sin_descripciones_no_cambian(): void
    {
        $html = $this->actingAs($this->jefe)
            ->get(route('operativo.evaluacion_paisaje.edit', $this->zona->id))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('data-descripciones', $html);
        $this->assertStringNotContainsString('mirado', $html);
        $this->assertStringNotContainsString('enfocado', $html);
        $this->assertStringNotContainsString('has-[:focus-visible]', $html);
    }

    private function afirmarDescripciones(string $clase, string $ruta, User $quien): \DOMXPath
    {
        $html = $this->actingAs($quien)
            ->get(route($ruta, $this->zona->id))
            ->assertOk()
            ->getContent();

        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $xpath = new \DOMXPath($dom);

        foreach ($clase::todos() as $campo => $criterio) {
            $visible = "(mirado ?? enfocado ?? valores['{$campo}'])";

            $bloque = $xpath->query("//*[@data-descripciones='{$campo}']/..")->item(0);
            $this->assertSame('{ mirado: null, enfocado: null }', $bloque?->getAttribute('x-data'));

            foreach ($criterio['descripciones'] as $nivel => $texto) {
                $radio = $xpath->query("//input[@name='{$campo}' and @value='{$nivel}']")->item(0);
                $this->assertNotNull($radio, "{$campo}: no hay botón para el nivel {$nivel}.");

                // Se sigue el aria-describedby del botón: afirma a la vez que
                // el texto está y que está atado al nivel que le toca.
                $id = $radio->getAttribute('aria-describedby');
                $descripcion = $xpath->query("//*[@id='{$id}']")->item(0);
                $this->assertNotNull($descripcion, "{$campo}, nivel {$nivel}: sin descripción.");
                $this->assertStringContainsString($texto, $descripcion->textContent);

                // Qué frase se ve: la suya y solo cuando toca su nivel.
                $this->assertSame(
                    "{ 'invisible': {$visible} !== {$nivel} }",
                    $descripcion->getAttribute(':class'),
                    "{$campo}, nivel {$nivel}: la frase se muestra cuando no es."
                );

                $label = $radio->parentNode;
                foreach ([
                    'x-on:mouseenter' => "mirado = {$nivel}",
                    'x-on:mouseleave' => 'mirado = null',
                    'x-on:focusin'    => "enfocado = {$nivel}",
                    'x-on:focusout'   => 'enfocado = null',
                ] as $atributo => $esperado) {
                    $this->assertSame($esperado, $label->getAttribute($atributo), "{$campo}, nivel {$nivel}: {$atributo}.");
                }
                $this->assertStringContainsString('has-[:focus-visible]:outline-indigo-600', $label->getAttribute('class'));
            }

            $invitacion = $xpath->query("//*[@data-descripciones='{$campo}']/p[1]")->item(0);
            $this->assertSame("{ 'invisible': {$visible} !== null }", $invitacion?->getAttribute(':class'));

            $linea = $xpath->query("//*[@data-descripciones='{$campo}']")->item(0);
            $this->assertStringContainsString('Elige el nivel que describe el territorio', $linea->textContent);
            $this->assertStringContainsString(
                'Fuente: ' . $criterio['fuente'],
                $xpath->query("//*[@data-fuente='{$campo}']")->item(0)?->textContent ?? ''
            );
        }

        return $xpath;
    }
}
