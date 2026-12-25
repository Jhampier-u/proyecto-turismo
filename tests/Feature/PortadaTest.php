<?php

namespace Tests\Feature;

use App\Matrices\Producto\Catalogo;
use App\Matrices\Registro;
use App\Models\User;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** La única página que se ve sin cuenta: no puede prometer lo que no hay. */
class PortadaTest extends TestCase
{
    use RefreshDatabase;

    public function test_nombra_las_mismas_matrices_que_la_aplicacion(): void
    {
        $respuesta = $this->get('/')->assertOk()->assertSee('Treinta matrices');

        // «Treinta» va escrito en letra: si se añade una, hay que cambiarlo.
        $this->assertCount(30, Registro::matrices() + Catalogo::ENTRADAS);

        foreach (Registro::ENTRADAS + Catalogo::ENTRADAS as $entrada) {
            $respuesta->assertSee($entrada['nombre']);
        }
    }

    public function test_no_tiene_enlaces_vacios_ni_anclas_rotas(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsString('href="#"', $html);

        preg_match_all('/href="#([^"]+)"/', $html, $anclas);
        $this->assertNotEmpty($anclas[1]);
        foreach ($anclas[1] as $ancla) {
            $this->assertStringContainsString("id=\"{$ancla}\"", $html);
        }
    }

    public function test_da_el_contacto_oficial_de_la_universidad(): void
    {
        $this->get('/')
            ->assertSee('(593) 7 409 1000')
            ->assertSee('comunica@uazuay.edu.ec')
            ->assertSee('Av. 24 de Mayo 7-77 y Hernán Malo')
            ->assertDontSee('408 8000');
    }

    public function test_ofrece_entrar_o_volver_al_panel(): void
    {
        $this->get('/')->assertSee('Iniciar sesión')->assertDontSee('Ir al panel');

        $this->seed(SystemSeeder::class);
        $this->actingAs(User::factory()->create())->get('/')
            ->assertSee('Ir al panel')
            ->assertDontSee('Iniciar sesión');
    }
}
